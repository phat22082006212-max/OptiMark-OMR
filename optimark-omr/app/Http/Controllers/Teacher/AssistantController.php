<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherAssistantConversation;
use App\Models\TeacherAssistantMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function index(Request $request, ?TeacherAssistantConversation $conversation = null): View
    {
        $teacher = $request->user();

        if (!$teacher?->hasRole('teacher')) {
            abort(403);
        }

        if ($conversation && (int) $conversation->teacher_id !== (int) $teacher->id) {
            abort(404);
        }

        $allConversations = TeacherAssistantConversation::query()
            ->where('teacher_id', $teacher->id)
            ->orderByDesc('is_pinned')
            ->orderByDesc('pinned_at')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        $pinnedConversations = $allConversations
            ->where('is_pinned', true)
            ->values();

        $recentConversations = $allConversations
            ->where('is_pinned', false)
            ->values();

        $currentConversation = $conversation ?: $allConversations->first();

        $messages = collect();

        if ($currentConversation) {
            $messages = $currentConversation->messages()
                ->oldest()
                ->get();
        }

        return view('teacher.assistant.index', compact(
            'pinnedConversations',
            'recentConversations',
            'currentConversation',
            'messages'
        ));
    }

    public function createConversation(Request $request): RedirectResponse
    {
        $teacher = $request->user();

        if (!$teacher?->hasRole('teacher')) {
            abort(403);
        }

        $conversation = TeacherAssistantConversation::create([
            'teacher_id' => $teacher->id,
            'title' => 'Cuộc trò chuyện mới',
            'last_message_at' => now(),
        ]);

        return redirect()->route('teacher.assistant.show', $conversation);
    }

    public function destroy(Request $request, TeacherAssistantConversation $conversation): RedirectResponse
    {
        if ((int) $conversation->teacher_id !== (int) $request->user()->id) {
            abort(404);
        }

        $conversation->delete();

        return redirect()
            ->route('teacher.assistant.index')
            ->with('success', 'Đã xóa cuộc trò chuyện.');
    }

    public function togglePin(Request $request, TeacherAssistantConversation $conversation): RedirectResponse
    {
        if ((int) $conversation->teacher_id !== (int) $request->user()->id) {
            abort(404);
        }

        $willPin = !$conversation->is_pinned;

        $conversation->update([
            'is_pinned' => $willPin,
            'pinned_at' => $willPin ? now() : null,
        ]);

        return back()->with(
            'success',
            $willPin ? 'Đã ghim cuộc trò chuyện.' : 'Đã bỏ ghim cuộc trò chuyện.'
        );
    }

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1200'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $teacher = $request->user();

        if (!$teacher?->hasRole('teacher')) {
            return response()->json([
                'ok' => false,
                'reply' => 'Bạn không có quyền sử dụng trợ lý này.',
            ], 403);
        }

        $conversation = $this->resolveConversation(
            teacherId: (int) $teacher->id,
            conversationId: $validated['conversation_id'] ?? null,
            message: $validated['message']
        );

        $userMessage = TeacherAssistantMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $validated['message'],
        ]);

        if ($conversation->title === 'Cuộc trò chuyện mới' || blank($conversation->title)) {
            $conversation->title = mb_strimwidth($validated['message'], 0, 60, '...');
        }

        $conversation->last_message_at = now();
        $conversation->save();

        $apiKey = (string) config('services.anthropic.key');

        if ($apiKey === '') {
            $reply = 'Chưa cấu hình ANTHROPIC_API_KEY trong file .env.';

            TeacherAssistantMessage::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $reply,
            ]);

            return response()->json([
                'ok' => false,
                'conversation_id' => $conversation->id,
                'conversation_title' => $conversation->title,
                'reply' => $reply,
            ], 422);
        }

        $context = $this->buildTeacherContext((int) $teacher->id);

        $historyMessages = $conversation->messages()
            ->where('id', '!=', $userMessage->id)
            ->latest()
            ->limit(10)
            ->get()
            ->reverse()
            ->map(function (TeacherAssistantMessage $message) {
                return [
                    'role' => $message->role === 'assistant' ? 'assistant' : 'user',
                    'content' => $message->role === 'assistant'
                        ? $this->cleanAssistantReply($message->content)
                        : $message->content,
                ];
            })
            ->values()
            ->all();

        $historyMessages[] = [
            'role' => 'user',
            'content' => "Câu hỏi mới của giảng viên: {$validated['message']}

BẮT BUỘC:
- Trả lời 100% bằng tiếng Việt.
- Không tự giới thiệu kiểu “I'm Claude” hoặc “I can help you write code”.
- Không dùng Markdown in đậm, không dùng ký tự ** hoặc __.
- Chỉ trả lời trong phạm vi hệ thống OptiMark OMR.
- Nếu câu hỏi chỉ là chào hỏi, hãy chào lại ngắn gọn bằng tiếng Việt và gợi ý giảng viên hỏi về kỳ thi, mã đề, nhóm thi, bài chấm, cảnh báo hoặc công bố điểm.
- Nếu có link phù hợp trong context, hãy đưa link nội bộ để giảng viên bấm vào.",
        ];

        try {
            $response = Http::timeout(70)
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => config('services.anthropic.version', '2023-06-01'),
                    'content-type' => 'application/json',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
                ])
                ->post(rtrim((string) config('services.anthropic.base_url'), '/') . '/v1/messages', [
                    'model' => config('services.anthropic.model', 'claude-sonnet-4-6'),
                    'max_tokens' => 1200,
                    'system' => $this->systemPrompt($context),
                    'messages' => $historyMessages,
                ]);

            if (!$response->successful()) {
                $reply = 'Trợ lý đang tạm thời không phản hồi được. Vui lòng kiểm tra API key, model hoặc proxy Claude.';

                TeacherAssistantMessage::create([
                    'conversation_id' => $conversation->id,
                    'role' => 'assistant',
                    'content' => $reply,
                    'meta' => [
                        'status' => $response->status(),
                        'body' => mb_substr($response->body(), 0, 500),
                    ],
                ]);

                return response()->json([
                    'ok' => false,
                    'conversation_id' => $conversation->id,
                    'conversation_title' => $conversation->title,
                    'reply' => $reply,
                    'debug' => app()->isLocal() ? $response->json() : null,
                ], 502);
            }

            $json = $response->json();

            $reply = collect($json['content'] ?? [])
                ->where('type', 'text')
                ->pluck('text')
                ->implode("\n\n");

            $reply = trim($reply) !== ''
                ? trim($reply)
                : 'Trợ lý chưa tạo được phản hồi phù hợp.';

            $reply = $this->cleanAssistantReply($reply);

            $usage = $json['usage'] ?? [];
            $inputTokens = (int) ($usage['input_tokens'] ?? 0);
            $outputTokens = (int) ($usage['output_tokens'] ?? 0);
            $totalTokens = $inputTokens + $outputTokens;

            TeacherAssistantMessage::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $reply,
                'model' => (string) ($json['model'] ?? config('services.anthropic.model')),
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $totalTokens,
                'cost_usd' => $this->estimateCost(
                    model: (string) ($json['model'] ?? config('services.anthropic.model')),
                    inputTokens: $inputTokens,
                    outputTokens: $outputTokens
                ),
                'meta' => [
                    'id' => $json['id'] ?? null,
                    'stop_reason' => $json['stop_reason'] ?? null,
                ],
            ]);

            $conversation->update([
                'last_message_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'conversation_id' => $conversation->id,
                'conversation_title' => $conversation->title,
                'reply' => $reply,
                'usage' => [
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                    'total_tokens' => $totalTokens,
                ],
            ]);
        } catch (\Throwable $exception) {
            $reply = 'Không kết nối được tới Claude/proxy. Vui lòng kiểm tra mạng, proxy hoặc API key.';

            TeacherAssistantMessage::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $reply,
                'meta' => [
                    'error' => $exception->getMessage(),
                ],
            ]);

            return response()->json([
                'ok' => false,
                'conversation_id' => $conversation->id,
                'conversation_title' => $conversation->title,
                'reply' => $reply,
            ], 502);
        }
    }

    private function resolveConversation(int $teacherId, ?int $conversationId, string $message): TeacherAssistantConversation
    {
        if ($conversationId) {
            $conversation = TeacherAssistantConversation::query()
                ->where('teacher_id', $teacherId)
                ->where('id', $conversationId)
                ->first();

            if ($conversation) {
                return $conversation;
            }
        }

        return TeacherAssistantConversation::create([
            'teacher_id' => $teacherId,
            'title' => mb_strimwidth($message, 0, 60, '...'),
            'last_message_at' => now(),
        ]);
    }

    private function systemPrompt(string $context): string
    {
        return <<<PROMPT
Bạn là trợ lý AI tiếng Việt dành riêng cho giảng viên trong hệ thống OptiMark OMR.

Vai trò của bạn:
- Hỗ trợ giảng viên tra cứu nhanh dữ liệu thuộc quyền của chính giảng viên đó.
- Hướng dẫn thao tác trong hệ thống OptiMark OMR.
- Khi có route/link phù hợp trong context, hãy đưa link nội bộ để giảng viên bấm vào.
- Nếu nhắc tới một kỳ thi, nhóm thi hoặc bài chấm cụ thể, ưu tiên đưa link liên quan nếu context có.

Quy tắc bắt buộc:
- Luôn trả lời 100% bằng tiếng Việt, kể cả khi người dùng hỏi bằng tiếng Anh.
- Không tự giới thiệu là Claude.
- Không trả lời kiểu trợ lý lập trình chung.
- Không dùng Markdown in đậm, không dùng ký tự ** hoặc __.
- Nếu cần liệt kê, chỉ dùng dấu gạch đầu dòng bình thường.
- Chỉ hỗ trợ các nội dung thuộc hệ thống OptiMark OMR: dashboard, kỳ thi, mã đề, đáp án, nhóm thi, chấm bài, bài cảnh báo, tô đôi, manual_review, kết quả, công bố điểm, gửi thông báo điểm.
- Chỉ sử dụng dữ liệu thuộc quyền giảng viên hiện tại trong context.
- Không bịa số liệu, không bịa link.
- Không tiết lộ dữ liệu của giảng viên khác.
- Không hướng dẫn xóa dữ liệu hàng loạt.
- Nếu người dùng hỏi ngoài phạm vi, trả lời ngắn rằng bạn chỉ hỗ trợ nghiệp vụ chấm bài OMR trong OptiMark.
- Nếu người dùng chỉ chào như “hello”, “hi”, hãy chào lại bằng tiếng Việt và gợi ý các câu hỏi phù hợp.
- Khi hướng dẫn thao tác, trình bày ngắn, rõ, dễ làm.
- Nếu dữ liệu chưa có, nói rõ là chưa có dữ liệu.

Cách trả link:
- Nếu context có URL, hãy đưa URL đó ở cuối dòng, ví dụ: Mở trang chấm bài: /teacher/grading
- Không tạo URL mới nếu context không cung cấp.
- Với bài chấm cụ thể, dùng link dạng /teacher/grading/{submission_id} nếu context có submission_id.
- Với kỳ thi cụ thể, dùng link dạng /teacher/exams/{exam_id} nếu context có exam_id.
- Với kết quả, dùng /teacher/results.
- Với dashboard, dùng /teacher/dashboard.

Dữ liệu hệ thống, CSDL và route thuộc quyền giảng viên hiện tại:
{$context}
PROMPT;
    }

    private function teacherRouteContext(): string
    {
        $lines = [];

        $lines[] = 'Bản đồ chức năng/route giảng viên:';
        $lines[] = '- Dashboard giảng viên: /teacher/dashboard';
        $lines[] = '- Danh sách kỳ thi: /teacher/exams';
        $lines[] = '- Tạo kỳ thi mới: /teacher/exams/create';
        $lines[] = '- Trang chấm bài: /teacher/grading';
        $lines[] = '- Trang kết quả: /teacher/results';
        $lines[] = '- Xuất kết quả: /teacher/results/export';
        $lines[] = '- Trợ lý AI: /teacher/assistant';

        $lines[] = 'Route động:';
        $lines[] = '- Chi tiết kỳ thi: /teacher/exams/{exam_id}';
        $lines[] = '- Sửa kỳ thi: /teacher/exams/{exam_id}/edit';
        $lines[] = '- Nhập/sửa đáp án theo mã đề: /teacher/exam-codes/{exam_code_id}/answer-keys/edit';
        $lines[] = '- Chi tiết bài chấm/review: /teacher/grading/{submission_id}';
        $lines[] = '- Công bố điểm nhóm thi: POST /teacher/exam-groups/{exam_group_id}/publish-results';
        $lines[] = '- Hủy công bố điểm nhóm thi: POST /teacher/exam-groups/{exam_group_id}/unpublish-results';
        $lines[] = '- Gửi email thông báo kết quả: POST /teacher/exam-groups/{exam_group_id}/send-result-notifications';

        return implode("\n", $lines);
    }

    private function buildTeacherContext(int $teacherId): string
    {
        $lines = [];

        $lines[] = $this->teacherRouteContext();

        $lines[] = '';
        $lines[] = 'Tóm tắt cấu trúc CSDL OptiMark OMR:';
        $lines[] = '- users/roles/permissions: tài khoản, vai trò, phân quyền.';
        $lines[] = '- subjects: kho học phần KH03 do admin import.';
        $lines[] = '- school_students: kho sinh viên, dùng để ghép MSSV/họ tên/tài khoản sinh viên.';
        $lines[] = '- exams: kỳ thi/học phần do giảng viên tạo.';
        $lines[] = '- exam_codes: mã đề thuộc kỳ thi.';
        $lines[] = '- answer_keys: đáp án đúng từng câu theo mã đề.';
        $lines[] = '- exam_groups: nhóm thi, lịch/ca/phòng, trạng thái công bố điểm.';
        $lines[] = '- submission_batches: đợt upload/chấm bài.';
        $lines[] = '- submissions: kết quả chấm từng phiếu trả lời.';
        $lines[] = '- submission_artifacts: ảnh gốc/ảnh làm phẳng/ảnh chú thích của bài chấm.';
        $lines[] = '- submission_review_logs: lịch sử giảng viên hiệu chỉnh bài chấm.';
        $lines[] = '- system_logs: nhật ký thao tác hệ thống.';
        $lines[] = '';

        $examCount = DB::table('exams')
            ->where('teacher_id', $teacherId)
            ->count();

        $lines[] = "Tổng kỳ thi của giảng viên: {$examCount}.";

        $recentExams = DB::table('exams')
            ->where('teacher_id', $teacherId)
            ->select('id', 'subject_code', 'subject_name', 'status', 'question_count', 'created_at')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $lines[] = '';
        $lines[] = 'Kỳ thi gần đây:';

        foreach ($recentExams as $exam) {
            $examCodeCount = DB::table('exam_codes')
                ->where('exam_id', $exam->id)
                ->count();

            $groupCount = DB::table('exam_groups')
                ->where('exam_id', $exam->id)
                ->count();

            $submissionCount = DB::table('submissions')
                ->where('exam_id', $exam->id)
                ->count();

            $examUrl = "/teacher/exams/{$exam->id}";
            $examEditUrl = "/teacher/exams/{$exam->id}/edit";

            $lines[] = "- exam_id {$exam->id}, {$exam->subject_code} - {$exam->subject_name}: trạng thái {$exam->status}, {$exam->question_count} câu, {$examCodeCount} mã đề, {$groupCount} nhóm thi, {$submissionCount} bài chấm. Link xem: {$examUrl}. Link sửa: {$examEditUrl}.";
        }

        $recentExamCodes = DB::table('exam_codes')
            ->join('exams', 'exam_codes.exam_id', '=', 'exams.id')
            ->where('exams.teacher_id', $teacherId)
            ->select(
                'exam_codes.id',
                'exam_codes.code',
                'exam_codes.exam_id',
                'exams.subject_code',
                'exams.subject_name'
            )
            ->latest('exam_codes.created_at')
            ->limit(12)
            ->get();

        $lines[] = '';
        $lines[] = 'Mã đề gần đây và link nhập đáp án:';

        foreach ($recentExamCodes as $code) {
            $answerKeyUrl = "/teacher/exam-codes/{$code->id}/answer-keys/edit";

            $answerKeyCount = DB::table('answer_keys')
                ->where('exam_code_id', $code->id)
                ->count();

            $lines[] = "- exam_code_id {$code->id}, mã {$code->code}, kỳ thi {$code->subject_code} - {$code->subject_name}, đã có {$answerKeyCount} đáp án. Link đáp án: {$answerKeyUrl}.";
        }

        $submissionQuery = DB::table('submissions')
            ->where('teacher_id', $teacherId);

        $totalSubmissions = (clone $submissionQuery)->count();

        $warningSubmissions = (clone $submissionQuery)
            ->whereIn('status', ['warning', 'manual_review'])
            ->count();

        $manualReviewSubmissions = (clone $submissionQuery)
            ->where('status', 'manual_review')
            ->count();

        $multipleSubmissions = Schema::hasColumn('submissions', 'multiple_count')
            ? (clone $submissionQuery)->where('multiple_count', '>', 0)->count()
            : 0;

        $gradedSubmissions = (clone $submissionQuery)
            ->where('status', 'graded')
            ->count();

        $reviewedSubmissions = (clone $submissionQuery)
            ->where('status', 'reviewed')
            ->count();

        $averageScore = round((float) (clone $submissionQuery)
            ->whereNotNull('score')
            ->avg('score'), 2);

        $lines[] = '';
        $lines[] = "Tổng bài đã chấm: {$totalSubmissions}.";
        $lines[] = "Bài đã chấm bình thường graded: {$gradedSubmissions}.";
        $lines[] = "Bài đã hiệu chỉnh reviewed: {$reviewedSubmissions}.";
        $lines[] = "Bài có cảnh báo hoặc cần kiểm tra: {$warningSubmissions}.";
        $lines[] = "Bài cần kiểm tra bắt buộc manual_review: {$manualReviewSubmissions}.";
        $lines[] = "Bài tô đôi: {$multipleSubmissions}.";
        $lines[] = "Điểm trung bình các bài có điểm: {$averageScore}.";

        $recentWarningSelect = [
            'submissions.id',
            'submissions.student_code',
            'submissions.student_name',
            'submissions.status',
            'submissions.score',
            'submissions.graded_at',
            'exams.subject_code',
            'exams.subject_name',
            'exam_groups.group_name',
            'exam_codes.code as exam_code',
        ];

        if (Schema::hasColumn('submissions', 'multiple_count')) {
            $recentWarningSelect[] = 'submissions.multiple_count';
        }

        $recentWarnings = DB::table('submissions')
            ->leftJoin('exams', 'submissions.exam_id', '=', 'exams.id')
            ->leftJoin('exam_groups', 'submissions.exam_group_id', '=', 'exam_groups.id')
            ->leftJoin('exam_codes', 'submissions.exam_code_id', '=', 'exam_codes.id')
            ->where('submissions.teacher_id', $teacherId)
            ->whereIn('submissions.status', ['warning', 'manual_review'])
            ->select($recentWarningSelect)
            ->latest('submissions.graded_at')
            ->limit(10)
            ->get();

        $lines[] = '';
        $lines[] = 'Các bài cần chú ý gần đây:';

        foreach ($recentWarnings as $submission) {
            $student = trim(($submission->student_code ?: '--') . ' ' . ($submission->student_name ?: ''));
            $multipleCount = (int) ($submission->multiple_count ?? 0);
            $submissionUrl = "/teacher/grading/{$submission->id}";

            $lines[] = "- submission_id {$submission->id}, {$student}, {$submission->subject_code}, nhóm {$submission->group_name}, mã đề {$submission->exam_code}, trạng thái {$submission->status}, tô đôi {$multipleCount}, điểm {$submission->score}. Link kiểm tra: {$submissionUrl}.";
        }

        $groups = DB::table('exam_groups')
            ->join('exams', 'exam_groups.exam_id', '=', 'exams.id')
            ->where('exams.teacher_id', $teacherId)
            ->select(
                'exam_groups.id',
                'exam_groups.group_name',
                'exam_groups.results_published_at',
                'exams.id as exam_id',
                'exams.subject_code',
                'exams.subject_name'
            )
            ->latest('exam_groups.created_at')
            ->limit(12)
            ->get();

        $lines[] = '';
        $lines[] = 'Nhóm thi gần đây:';

        foreach ($groups as $group) {
            $published = $group->results_published_at ? 'đã công bố' : 'chưa công bố';
            $examUrl = "/teacher/exams/{$group->exam_id}";
            $publishUrl = "/teacher/exam-groups/{$group->id}/publish-results";
            $unpublishUrl = "/teacher/exam-groups/{$group->id}/unpublish-results";
            $notifyUrl = "/teacher/exam-groups/{$group->id}/send-result-notifications";

            $submissionCount = DB::table('submissions')
                ->where('exam_group_id', $group->id)
                ->count();

            $blockCount = DB::table('submissions')
                ->where('exam_group_id', $group->id)
                ->where('status', 'manual_review')
                ->count();

            $warningCount = DB::table('submissions')
                ->where('exam_group_id', $group->id)
                ->where('status', 'warning')
                ->count();

            $lines[] = "- exam_group_id {$group->id}, {$group->subject_code} - {$group->subject_name}, nhóm {$group->group_name}: {$published}, {$submissionCount} bài, {$warningCount} warning, {$blockCount} manual_review. Link kỳ thi: {$examUrl}. Công bố: {$publishUrl}. Hủy công bố: {$unpublishUrl}. Gửi thông báo: {$notifyUrl}.";
        }

        $recentBatches = DB::table('submission_batches')
            ->leftJoin('exams', 'submission_batches.exam_id', '=', 'exams.id')
            ->leftJoin('exam_groups', 'submission_batches.exam_group_id', '=', 'exam_groups.id')
            ->leftJoin('exam_codes', 'submission_batches.exam_code_id', '=', 'exam_codes.id')
            ->where('submission_batches.teacher_id', $teacherId)
            ->select(
                'submission_batches.id',
                'submission_batches.title',
                'submission_batches.status',
                'submission_batches.total_files',
                'submission_batches.processed_files',
                'submission_batches.success_files',
                'submission_batches.warning_files',
                'submission_batches.error_files',
                'exams.subject_code',
                'exams.subject_name',
                'exam_groups.group_name',
                'exam_codes.code as exam_code'
            )
            ->latest('submission_batches.created_at')
            ->limit(8)
            ->get();

        $lines[] = '';
        $lines[] = 'Đợt chấm gần đây:';

        foreach ($recentBatches as $batch) {
            $lines[] = "- batch_id {$batch->id}, {$batch->title}, {$batch->subject_code} - {$batch->subject_name}, nhóm {$batch->group_name}, mã đề {$batch->exam_code}, trạng thái {$batch->status}, xử lý {$batch->processed_files}/{$batch->total_files}, thành công {$batch->success_files}, cảnh báo {$batch->warning_files}, lỗi {$batch->error_files}.";
        }

        $lines[] = '';
        $lines[] = 'Ghi chú nghiệp vụ quan trọng:';
        $lines[] = '- Cảnh báo tô đôi chỉ là warning, không chặn công bố điểm.';
        $lines[] = '- Câu tô đôi không được cộng điểm.';
        $lines[] = '- Thiếu MSSV hoặc sai mã đề là manual_review, cần kiểm tra trước khi công bố.';
        $lines[] = '- Giảng viên chỉ được xem/sửa dữ liệu có teacher_id là tài khoản hiện tại.';
        $lines[] = '- Điểm sinh viên chỉ hiển thị khi nhóm thi có results_published_at.';
        $lines[] = '- Khi trả lời, nếu người dùng muốn thao tác, hãy đưa link nội bộ phù hợp từ context.';

        return implode("\n", $lines);
    }

    private function cleanAssistantReply(string $text): string
    {
        $text = preg_replace('/\*\*(.*?)\*\*/u', '$1', $text);
        $text = preg_replace('/__(.*?)__/u', '$1', $text);
        $text = preg_replace('/^\s{0,3}#{1,6}\s+/m', '', $text);
        $text = str_replace(['**', '__', '`'], '', $text);

        return trim($text);
    }

    private function estimateCost(string $model, int $inputTokens, int $outputTokens): float
    {
        $prices = [
            'claude-opus-4-7' => ['in' => 5.0, 'out' => 25.0],
            'claude-sonnet-4-6' => ['in' => 3.0, 'out' => 15.0],
            'claude-haiku-4-5' => ['in' => 1.0, 'out' => 5.0],
        ];

        $price = $prices[$model] ?? $prices['claude-sonnet-4-6'];

        return round(
            ($inputTokens / 1_000_000 * $price['in']) +
                ($outputTokens / 1_000_000 * $price['out']),
            6
        );
    }
}

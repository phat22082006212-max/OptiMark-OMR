<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherAssistantConversation;
use App\Models\TeacherAssistantMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;
use App\Models\SystemSetting;
use App\Support\AssistantPrompts;
use App\Support\AssistantActionExecutor;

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

    public function rename(Request $request, TeacherAssistantConversation $conversation): RedirectResponse
    {
        $teacher = $request->user();

        if (!$teacher?->hasRole('teacher')) {
            abort(403);
        }

        if ((int) $conversation->teacher_id !== (int) $teacher->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:80'],
        ]);

        $title = trim(preg_replace('/\s+/u', ' ', $validated['title']));

        if ($title === '') {
            return back()->with('error', 'Tên cuộc trò chuyện không được để trống.');
        }

        $conversation->update([
            'title' => $title,
        ]);

        return back()->with('success', 'Đã đổi tên cuộc trò chuyện.');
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
            'request_id' => ['nullable', 'string', 'max:100'],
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

        if (!$this->settingBool('assistant_enabled', true)) {
            return $this->storeAssistantReplyAndRespond(
                conversation: $conversation,
                reply: 'Trợ lý AI hiện đang bị tắt trong Cấu hình hệ thống. Vui lòng liên hệ quản trị viên.',
                model: 'local-disabled',
                inputTokens: 0,
                outputTokens: 0,
                meta: [
                    'source' => 'system_settings',
                    'setting' => 'assistant_enabled',
                ],
                status: 403,
                ok: false
            );
        }

        $quickReply = $this->settingBool('assistant_quick_reply_enabled', false)
            ? $this->quickAssistantReply($validated['message'])
            : null;

        if ($quickReply !== null) {
            return $this->storeAssistantReplyAndRespond(
                conversation: $conversation,
                reply: $quickReply,
                model: 'local-rule',
                inputTokens: 0,
                outputTokens: 0,
                meta: [
                    'source' => 'quick_reply',
                ]
            );
        }

        $apiKey = $this->assistantApiKey();

        if ($apiKey === '') {
            return $this->storeAssistantReplyAndRespond(
                conversation: $conversation,
                reply: 'Chưa cấu hình Claude API key trong Cấu hình hệ thống hoặc file .env.',
                model: 'local-error',
                inputTokens: 0,
                outputTokens: 0,
                meta: [
                    'error' => 'missing_api_key',
                ],
                status: 422,
                ok: false
            );
        }

        $teacherId = (int) $teacher->id;

        $requestId = (string) ($validated['request_id'] ?? '');

        $this->updateAssistantProgress(
            teacherId: $teacherId,
            requestId: $requestId,
            stage: 'received',
            title: 'Đã nhận câu hỏi',
            detail: $validated['message']
        );

        try {
            $sqlLookupContext = $this->settingBool('assistant_allow_sql_lookup', true)
                ? $this->buildAiSqlLookupContext(
                    teacherId: $teacherId,
                    message: $validated['message'],
                    apiKey: $apiKey,
                    requestId: $requestId
                )
                : 'Kết quả truy vấn SQL tự động: Admin đã tắt chức năng AI SQL lookup trong Cấu hình hệ thống.';

            $context = $this->buildTeacherContext($teacherId)
                . "\n\n"
                . $this->buildQuestionScopedContext($teacherId, $validated['message'])
                . "\n\n"
                . $sqlLookupContext;
        } catch (\Throwable $exception) {
            return $this->storeAssistantReplyAndRespond(
                conversation: $conversation,
                reply: 'Trợ lý đã nhận câu hỏi nhưng lỗi khi đọc dữ liệu hệ thống. Vui lòng kiểm tra log Laravel hoặc thử lại.',
                model: 'local-error',
                inputTokens: 0,
                outputTokens: 0,
                meta: [
                    'error' => $exception->getMessage(),
                    'stage' => 'build_context',
                ],
                status: 500,
                ok: false
            );
        }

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

        $answerInstruction = (string) $this->settingValue(
            'assistant_answer_instruction',
            AssistantPrompts::answerInstruction()
        );

        $historyMessages[] = [
            'role' => 'user',
            'content' => "Câu hỏi mới của giảng viên: {$validated['message']}\n\n{$answerInstruction}",
        ];

        $this->updateAssistantProgress(
            teacherId: $teacherId,
            requestId: $requestId,
            stage: 'final_answer',
            title: 'Đang tạo câu trả lời cuối',
            detail: 'Đang tổng hợp dữ liệu và viết câu trả lời tiếng Việt cho thầy/cô.'
        );

        try {
            $executor = new AssistantActionExecutor();
            $tools = $this->assistantActionsEnabled() ? $executor->toolDefinitions($teacher) : [];

            if (!empty($tools)) {
                $context .= $this->assistantActionInstructions();
            }

            $payload = [
                'model' => $this->assistantModel(),
                'max_tokens' => $this->assistantMaxTokens(),
                'system' => $this->systemPrompt($context),
            ];

            if (!empty($tools)) {
                $payload['tools'] = $tools;
            }

            $messages = $historyMessages;
            $inputTokens = 0;
            $outputTokens = 0;
            $model = $this->assistantModel();
            $json = null;
            $actionsPerformed = [];
            $maxLoops = 4;

            for ($loop = 0; $loop < $maxLoops; $loop++) {
                $response = Http::timeout(70)
                    ->withHeaders($this->anthropicHeaders($apiKey))
                    ->post($this->assistantBaseUrl() . '/v1/messages', $payload + ['messages' => $messages]);

                if (!$response->successful()) {
                    return $this->storeAssistantReplyAndRespond(
                        conversation: $conversation,
                        reply: 'Trợ lý đang tạm thời không phản hồi được. Vui lòng kiểm tra API key, model hoặc proxy Claude.',
                        model: $this->assistantModel(),
                        inputTokens: 0,
                        outputTokens: 0,
                        meta: [
                            'status' => $response->status(),
                            'body' => mb_substr($response->body(), 0, 500),
                            'stage' => 'final_answer',
                        ],
                        status: 502,
                        ok: false,
                        debug: app()->isLocal() ? $response->json() : null
                    );
                }

                $json = $response->json();

                $usage = $json['usage'] ?? [];
                $inputTokens += (int) ($usage['input_tokens'] ?? 0);
                $outputTokens += (int) ($usage['output_tokens'] ?? 0);
                $model = (string) ($json['model'] ?? $model);

                // Không còn yêu cầu chạy công cụ -> đây là câu trả lời cuối.
                if (($json['stop_reason'] ?? null) !== 'tool_use') {
                    break;
                }

                // Model yêu cầu chạy công cụ: thực thi rồi trả kết quả lại cho model.
                $messages[] = ['role' => 'assistant', 'content' => $json['content'] ?? []];

                $toolResults = [];

                foreach (($json['content'] ?? []) as $block) {
                    if (($block['type'] ?? '') !== 'tool_use') {
                        continue;
                    }

                    $this->updateAssistantProgress(
                        teacherId: $teacherId,
                        requestId: $requestId,
                        stage: 'action',
                        title: 'Đang thực hiện thao tác',
                        detail: 'Trợ lý đang thực hiện: ' . ($block['name'] ?? 'thao tác')
                    );

                    $result = $executor->execute(
                        $teacher,
                        (string) ($block['name'] ?? ''),
                        (array) ($block['input'] ?? [])
                    );

                    $actionsPerformed[] = ['name' => $block['name'] ?? '', 'ok' => (bool) $result['ok']];

                    $toolResults[] = [
                        'type' => 'tool_result',
                        'tool_use_id' => $block['id'] ?? '',
                        'content' => $result['message'],
                        'is_error' => !$result['ok'],
                    ];
                }

                $messages[] = ['role' => 'user', 'content' => $toolResults];
            }

            $reply = collect($json['content'] ?? [])
                ->where('type', 'text')
                ->pluck('text')
                ->implode("\n\n");

            $reply = trim($reply) !== ''
                ? trim($reply)
                : (count($actionsPerformed) > 0 ? 'Đã xử lý xong thao tác.' : 'Trợ lý chưa tạo được phản hồi phù hợp.');

            $reply = $this->cleanAssistantReply($reply);

            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'done',
                title: 'Hoàn tất',
                detail: 'Đã tạo câu trả lời và lưu lịch sử chat.',
                done: true
            );

            return $this->storeAssistantReplyAndRespond(
                conversation: $conversation,
                reply: $reply,
                model: $model,
                inputTokens: $inputTokens,
                outputTokens: $outputTokens,
                meta: [
                    'id' => $json['id'] ?? null,
                    'stop_reason' => $json['stop_reason'] ?? null,
                    'actions' => $actionsPerformed,
                ]
            );
        } catch (\Throwable $exception) {
            return $this->storeAssistantReplyAndRespond(
                conversation: $conversation,
                reply: 'Không kết nối được tới Claude/proxy. Vui lòng kiểm tra mạng, proxy hoặc API key.',
                model: $this->assistantModel(),
                inputTokens: 0,
                outputTokens: 0,
                meta: [
                    'error' => $exception->getMessage(),
                    'stage' => 'final_exception',
                ],
                status: 502,
                ok: false
            );
        }
    }
    private function quickAssistantReply(string $message): ?string
    {
        $text = trim(mb_strtolower($message));

        if ($text === '') {
            return null;
        }

        $compact = preg_replace('/\s+/u', ' ', $text);

        $greetings = [
            'hi',
            'hello',
            'helo',
            'xin chào',
            'chào',
            'chào bạn',
            'alo',
            'ê',
        ];

        if (in_array($compact, $greetings, true)) {
            return implode("\n", [
                'Chào thầy/cô, em là trợ lý AI của hệ thống OptiMark OMR.',
                '',
                'Em có thể hỗ trợ:',
                '- Tìm sinh viên theo MSSV hoặc họ tên',
                '- Xem bài chấm, điểm, trạng thái cảnh báo',
                '- Tìm bài cần kiểm tra trước khi công bố',
                '- Tìm nhóm thi chưa công bố điểm',
                '- Gợi ý link mở trang chấm bài, kết quả, kỳ thi',
                '',
                'Thầy/cô có thể hỏi ví dụ: “Tìm sinh viên 2082006204” hoặc “Nhóm thi nào chưa công bố điểm?”.',
            ]);
        }

        $programmingQuestions = [
            'bạn có giúp mình lập trình được không',
            'bạn có giúp mình lập trình được ko',
            'bạn giúp mình lập trình được không',
            'bạn giúp mình lập trình được ko',
            'có giúp lập trình được không',
            'có giúp lập trình được ko',
            'code được không',
            'code được ko',
        ];

        foreach ($programmingQuestions as $question) {
            if (str_contains($compact, $question)) {
                return implode("\n", [
                    'Trong khung trợ lý này, em ưu tiên hỗ trợ nghiệp vụ OptiMark OMR cho giảng viên.',
                    '',
                    'Em có thể hỗ trợ các nội dung liên quan hệ thống như:',
                    '- Tìm dữ liệu bài chấm, sinh viên, kỳ thi, nhóm thi',
                    '- Gợi ý thao tác trong trang chấm bài/kết quả',
                    '- Giải thích cảnh báo tô đôi, manual_review, công bố điểm',
                    '- Chỉ ra link nội bộ để mở đúng trang cần xử lý',
                    '',
                    'Nếu cần hỏi code của dự án, thầy/cô nên hỏi ở ChatGPT chính bên ngoài hệ thống để tránh trợ lý này truy vấn dữ liệu chấm bài không cần thiết.',
                ]);
            }
        }

        return null;
    }

    private function storeAssistantReplyAndRespond(
        TeacherAssistantConversation $conversation,
        string $reply,
        string $model = 'local',
        int $inputTokens = 0,
        int $outputTokens = 0,
        array $meta = [],
        int $status = 200,
        bool $ok = true,
        mixed $debug = null
    ): JsonResponse {
        $reply = $this->cleanAssistantReply($reply);

        $totalTokens = $inputTokens + $outputTokens;

        TeacherAssistantMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $reply,
            'model' => $model,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $totalTokens,
            'cost_usd' => $this->estimateCost(
                model: $model,
                inputTokens: $inputTokens,
                outputTokens: $outputTokens
            ),
            'meta' => $meta,
        ]);

        $conversation->update([
            'last_message_at' => now(),
        ]);

        $payload = [
            'ok' => $ok,
            'conversation_id' => $conversation->id,
            'conversation_title' => $conversation->title,
            'reply' => $reply,
            'usage' => [
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $totalTokens,
            ],
        ];

        if ($debug !== null) {
            $payload['debug'] = $debug;
        }

        return response()->json($payload, $status);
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

    private function anthropicHeaders(string $apiKey): array
    {
        return [
            'x-api-key' => $apiKey,
            'anthropic-version' => config('services.anthropic.version', '2023-06-01'),
            'content-type' => 'application/json',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
        ];
    }

    private function settingValue(string $key, mixed $default = null): mixed
    {
        try {
            if (!class_exists(SystemSetting::class) || !Schema::hasTable('system_settings')) {
                return $default;
            }

            return SystemSetting::getValue($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }

    private function settingBool(string $key, bool $default = false): bool
    {
        $value = $this->settingValue($key, $default ? '1' : '0');

        return in_array((string) $value, ['1', 'true', 'on', 'yes'], true);
    }

    private function assistantModel(): string
    {
        return (string) $this->settingValue(
            'assistant_model',
            config('services.anthropic.model', 'claude-sonnet-4-6')
        );
    }

    private function assistantPlannerModel(): string
    {
        $model = trim((string) $this->settingValue('assistant_planner_model', 'claude-haiku-4-5'));

        return $model !== '' ? $model : $this->assistantModel();
    }

    private function assistantBaseUrl(): string
    {
        return rtrim((string) $this->settingValue(
            'assistant_base_url',
            config('services.anthropic.base_url', 'https://1gw.gwai.cloud')
        ), '/');
    }
    private function assistantApiKey(): string
    {
        $dbKey = trim((string) $this->settingValue('assistant_api_key', ''));

        if ($dbKey !== '') {
            return $dbKey;
        }

        return trim((string) (
            config('services.anthropic.key')
            ?: env('ANTHROPIC_API_KEY')
            ?: env('CLAUDE_API_KEY')
        ));
    }

    private function assistantMaxTokens(): int
    {
        $tokens = (int) $this->settingValue('assistant_max_tokens', 1200);

        return max(128, min($tokens, 8192));
    }

    private function assistantActionsEnabled(): bool
    {
        return $this->settingBool('assistant_allow_actions', true);
    }

    private function assistantActionInstructions(): string
    {
        return "\n\nKHẢ NĂNG THỰC HIỆN THAO TÁC (rất quan trọng):\n"
            . "- Bạn được cấp một số công cụ (tools) để TẠO kỳ thi, TẠO mã đề, TẠO nhóm thi, SỬA thông tin kỳ thi cho đúng giảng viên hiện tại.\n"
            . "- Nếu thiếu thông tin bắt buộc, hãy HỎI THÊM; tuyệt đối không tự bịa dữ liệu.\n"
            . "- TRƯỚC KHI gọi bất kỳ công cụ ghi dữ liệu nào, hãy TÓM TẮT lại thông tin sẽ tạo/sửa rồi HỎI \"Thầy/cô xác nhận thực hiện không?\". CHỈ gọi công cụ SAU KHI giảng viên đã đồng ý (ví dụ: ok / đồng ý / xác nhận / tạo đi).\n"
            . "- Muốn tạo mã đề, tạo nhóm thi hoặc sửa kỳ thi thì cần exam_id: lấy từ danh sách kỳ thi phía trên (các dòng bắt đầu bằng 'exam_id ...'). Nếu chưa chắc là kỳ thi nào, hãy hỏi lại.\n"
            . "- Sau khi công cụ chạy xong, báo lại kết quả ngắn gọn bằng tiếng Việt kèm link trang liên quan nếu có.\n"
            . "- Bạn KHÔNG tự công bố điểm / gửi email / xoá dữ liệu. Với các việc đó, hãy hướng dẫn giảng viên bấm đúng nút trên giao diện.";
    }

    private function defaultAssistantSystemPrompt(): string
    {
        return AssistantPrompts::system();
    }

    private function defaultSqlPlannerPromptExtra(): string
    {
        return AssistantPrompts::sqlPlannerExtra();
    }

    private function defaultFinalRulesPrompt(): string
    {
        return AssistantPrompts::finalRules();
    }

    private function systemPrompt(string $context): string
    {
        $adminPrompt = (string) $this->settingValue(
            'assistant_system_prompt',
            $this->defaultAssistantSystemPrompt()
        );

        $finalRules = (string) $this->settingValue(
            'assistant_final_rules_prompt',
            $this->defaultFinalRulesPrompt()
        );

        return <<<PROMPT
{$adminPrompt}

Quy tắc bổ sung từ cấu hình hệ thống:
{$finalRules}

Dữ liệu hệ thống, CSDL, route và kết quả truy vấn thuộc quyền giảng viên hiện tại:
{$context}
PROMPT;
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

        $recentWarnings = $this->recentWarningSubmissions($teacherId);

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

            $lines[] = "- exam_group_id {$group->id}, {$group->subject_code} - {$group->subject_name}, nhóm {$group->group_name}: {$published}, {$submissionCount} bài, {$warningCount} warning, {$blockCount} manual_review. Link kỳ thi (mở trang): {$examUrl}. Việc công bố / hủy công bố / gửi email thông báo điểm được thực hiện bằng NÚT ngay trong nhóm thi ở trang kỳ thi này (thao tác POST, KHÔNG có đường link để bấm).";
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
        $lines[] = '- Điểm sinh viên chỉ hiển thị khi examGroup.results_published_at != null.';
        $lines[] = '- Khi trả lời, CHỈ đưa link tới các TRANG mở bằng GET (ví dụ trang kỳ thi, trang chấm bài, trang kết quả) để người dùng bấm mở.';
        $lines[] = '- TUYỆT ĐỐI KHÔNG đưa URL của thao tác POST/PUT/DELETE (công bố điểm, hủy công bố, gửi email, tạo/xóa mã đề, xóa nhóm thi...) thành đường link để người dùng bấm — bấm vào các URL đó sẽ báo lỗi "GET method not supported". Với những thao tác này, hãy hướng dẫn: mở trang kỳ thi tương ứng rồi bấm đúng nút (ví dụ nút "Công bố") ngay trong nhóm thi.';

        return implode("\n", $lines);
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
        $lines[] = '- Tạo mã đề: POST /teacher/exams/{exam_id}/exam-codes';
        $lines[] = '- Xóa mã đề: DELETE /teacher/exams/{exam_id}/exam-codes/{exam_code_id}';
        $lines[] = '- Tạo nhóm thi: POST /teacher/exams/{exam_id}/groups';
        $lines[] = '- Sửa nhóm thi: PUT/PATCH /teacher/exams/{exam_id}/groups/{exam_group_id}';
        $lines[] = '- Xóa nhóm thi: DELETE /teacher/exams/{exam_id}/groups/{exam_group_id}';
        $lines[] = '- Nhập/sửa đáp án theo mã đề: /teacher/exam-codes/{exam_code_id}/answer-keys/edit';
        $lines[] = '- Quét đáp án bằng AI: POST /teacher/exam-codes/{exam_code_id}/answer-keys/scan-ai';
        $lines[] = '- Chi tiết bài chấm/review: /teacher/grading/{submission_id}';
        $lines[] = '- Lưu review bài chấm: PUT /teacher/grading/{submission_id}/review';
        $lines[] = '- Công bố điểm nhóm thi: POST /teacher/exam-groups/{exam_group_id}/publish-results (làm bằng nút "Công bố" trên trang kỳ thi; KHÔNG đưa URL này thành link cho người dùng bấm).';
        $lines[] = '- Hủy công bố điểm nhóm thi: POST /teacher/exam-groups/{exam_group_id}/unpublish-results (làm bằng nút "Hủy" trên trang kỳ thi; KHÔNG đưa thành link).';
        $lines[] = '- Gửi email thông báo kết quả: POST /teacher/exam-groups/{exam_group_id}/send-result-notifications (làm bằng nút "Gửi mail" trên trang kỳ thi; KHÔNG đưa thành link).';
        $lines[] = 'LƯU Ý CHUNG: các dòng ghi POST/PUT/DELETE ở trên là hành động thực hiện bằng nút trong giao diện, KHÔNG phải đường link để bấm mở.';

        return implode("\n", $lines);
    }

    private function buildQuestionScopedContext(int $teacherId, string $message): string
    {
        $keywords = $this->extractAssistantKeywords($message);

        if (count($keywords) === 0) {
            return 'Kết quả tìm nhanh theo câu hỏi hiện tại: Không có từ khóa đủ rõ để tìm nhanh.';
        }

        $query = DB::table('submissions')
            ->leftJoin('exams', 'submissions.exam_id', '=', 'exams.id')
            ->leftJoin('exam_groups', 'submissions.exam_group_id', '=', 'exam_groups.id')
            ->leftJoin('exam_codes', 'submissions.exam_code_id', '=', 'exam_codes.id')
            ->where('submissions.teacher_id', $teacherId);

        $canJoinSchoolStudents = Schema::hasTable('school_students')
            && Schema::hasColumn('submissions', 'student_code_key')
            && Schema::hasColumn('school_students', 'student_code_key');

        if ($canJoinSchoolStudents) {
            $query->leftJoin('school_students', 'submissions.student_code_key', '=', 'school_students.student_code_key');
        }

        $query->where(function ($where) use ($keywords, $canJoinSchoolStudents) {
            foreach ($keywords as $keyword) {
                $like = '%' . $keyword . '%';
                $digits = preg_replace('/\D+/', '', $keyword);

                $where->orWhere('submissions.student_code', 'like', $like)
                    ->orWhere('submissions.student_name', 'like', $like)
                    ->orWhere('exams.subject_code', 'like', $like)
                    ->orWhere('exams.subject_name', 'like', $like)
                    ->orWhere('exam_groups.group_name', 'like', $like)
                    ->orWhere('exam_codes.code', 'like', $like);

                if ($digits !== '') {
                    $where->orWhere('submissions.student_code', 'like', '%' . $digits . '%');

                    if (Schema::hasColumn('submissions', 'student_code_key')) {
                        $where->orWhere('submissions.student_code_key', 'like', '%' . $digits . '%');
                    }

                    if ($canJoinSchoolStudents) {
                        $where->orWhere('school_students.student_code', 'like', '%' . $digits . '%')
                            ->orWhere('school_students.student_code_key', 'like', '%' . $digits . '%');
                    }
                }

                if ($canJoinSchoolStudents && Schema::hasColumn('school_students', 'full_name')) {
                    $where->orWhere('school_students.full_name', 'like', $like);
                }
            }
        });

        $selects = [
            'submissions.id',
            'submissions.student_code',
            'submissions.student_name',
            'submissions.score',
            'submissions.status',
            'submissions.correct_count',
            'submissions.wrong_count',
            'submissions.blank_count',
            'submissions.graded_at',
            'exams.subject_code',
            'exams.subject_name',
            'exam_groups.group_name',
            'exam_codes.code as exam_code',
        ];

        if (Schema::hasColumn('submissions', 'multiple_count')) {
            $selects[] = 'submissions.multiple_count';
        }

        if ($canJoinSchoolStudents && Schema::hasColumn('school_students', 'full_name')) {
            $selects[] = 'school_students.full_name as school_full_name';
        }

        $rows = $query
            ->select($selects)
            ->latest('submissions.graded_at')
            ->limit(12)
            ->get();

        $lines = [];
        $lines[] = 'Kết quả tìm nhanh theo câu hỏi hiện tại:';

        if ($rows->count() === 0) {
            $lines[] = '- Không tìm thấy bài chấm/sinh viên/kỳ thi nào khớp bằng tìm nhanh.';
            $lines[] = '- Nếu có phần SQL tự động bên dưới, hãy ưu tiên SQL tự động.';
            return implode("\n", $lines);
        }

        foreach ($rows as $row) {
            $studentName = $row->student_name ?: ($row->school_full_name ?? '--');
            $multipleCount = (int) ($row->multiple_count ?? 0);
            $submissionUrl = "/teacher/grading/{$row->id}";

            $lines[] = "- submission_id {$row->id}, MSSV {$row->student_code}, họ tên {$studentName}, kỳ thi {$row->subject_code} - {$row->subject_name}, nhóm {$row->group_name}, mã đề {$row->exam_code}, điểm {$row->score}, đúng {$row->correct_count}, sai {$row->wrong_count}, trống {$row->blank_count}, tô đôi {$multipleCount}, trạng thái {$row->status}. Link xem bài: {$submissionUrl}.";
        }

        $lines[] = '- Link xem bảng điểm tổng hợp: /teacher/results.';

        return implode("\n", $lines);
    }

    private function buildAiSqlLookupContext(int $teacherId, string $message, string $apiKey, ?string $requestId = null): string
    {
        $message = trim($message);

        if ($message === '' || $apiKey === '') {
            return '';
        }

        $this->updateAssistantProgress(
            teacherId: $teacherId,
            requestId: $requestId,
            stage: 'schema',
            title: 'Đang đọc schema CSDL',
            detail: 'Laravel đang lấy danh sách bảng/cột được phép cho AI lập SQL.'
        );

        $schemaContext = $this->buildAllowedDatabaseSchemaContext();

        try {
            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'planner_call',
                title: 'Claude lần 1 đang viết SQL',
                detail: 'Đang gửi schema + câu hỏi sang Claude để tạo SELECT an toàn.'
            );

            $response = Http::timeout(45)
                ->withHeaders($this->anthropicHeaders($apiKey))
                ->post($this->assistantBaseUrl() . '/v1/messages', [
                    'model' => $this->assistantPlannerModel(),
                    'max_tokens' => min($this->assistantMaxTokens(), 900),
                    'system' => $this->sqlPlannerPrompt($teacherId, $schemaContext),
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => $message,
                        ],
                    ],
                ]);

            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'planner_response',
                title: 'Đã nhận phản hồi Claude lần 1',
                detail: 'Claude đã trả về kế hoạch SQL thô.'
            );

            if (!$response->successful()) {
                $this->updateAssistantProgress(
                    teacherId: $teacherId,
                    requestId: $requestId,
                    stage: 'planner_error',
                    title: 'Claude lần 1 lỗi',
                    detail: 'Không gọi được AI SQL planner.'
                );

                return 'Kết quả truy vấn SQL tự động: Không gọi được AI SQL planner.';
            }

            $json = $response->json();

            $plannerText = collect($json['content'] ?? [])
                ->where('type', 'text')
                ->pluck('text')
                ->implode("\n");

            $plan = $this->parseSqlPlan($plannerText);

            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'planner_raw',
                title: 'Claude lần 1 đã viết xong',
                detail: 'Đã lập xong kế hoạch truy vấn.'
            );

            if (!($plan['should_query'] ?? false)) {
                $this->updateAssistantProgress(
                    teacherId: $teacherId,
                    requestId: $requestId,
                    stage: 'no_sql_needed',
                    title: 'Không cần truy vấn SQL',
                    detail: (string) ($plan['reason'] ?? 'Câu hỏi không cần query riêng.')
                );

                return 'Kết quả truy vấn SQL tự động: Câu hỏi này không cần truy vấn SQL riêng.';
            }

            $sql = trim((string) ($plan['sql'] ?? ''));

            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'generated_sql',
                title: 'Đã tạo truy vấn tra cứu',
                detail: 'Đang chuẩn bị câu truy vấn dữ liệu thuộc quyền của thầy/cô.'
            );

            $validationError = $this->validateAiSql($sql, $teacherId);

            if ($validationError !== null) {
                $this->updateAssistantProgress(
                    teacherId: $teacherId,
                    requestId: $requestId,
                    stage: 'sql_blocked',
                    title: 'SQL bị Laravel chặn',
                    detail: $validationError
                );

                return implode("\n", [
                    'Kết quả truy vấn SQL tự động:',
                    '- AI có tạo SQL nhưng bị Laravel chặn vì không an toàn hoặc không đúng phạm vi.',
                    "- Lý do: {$validationError}",
                    "- SQL bị chặn: {$sql}",
                ]);
            }

            $sql = $this->ensureSqlLimit($sql);

            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'sql_validated',
                title: 'Truy vấn hợp lệ, đang đọc dữ liệu',
                detail: 'Câu truy vấn đã qua kiểm tra an toàn, đang lấy dữ liệu từ hệ thống.'
            );

            $rows = collect(DB::select($sql))
                ->map(fn($row) => (array) $row)
                ->values();

            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'db_result',
                title: 'Đã truy vấn CSDL thật',
                detail: 'Số dòng trả về: ' . $rows->count()
            );

            if ($rows->count() === 0) {
                return implode("\n", [
                    'Kết quả truy vấn SQL tự động:',
                    '- SQL đã chạy an toàn nhưng không có bản ghi khớp.',
                    "- SQL: {$sql}",
                ]);
            }

            $lines = [];
            $lines[] = 'Kết quả truy vấn SQL tự động từ CSDL thật:';
            $lines[] = "- SQL đã chạy: {$sql}";
            $lines[] = "- Số dòng tìm thấy: {$rows->count()}";

            foreach ($rows->take(20) as $index => $row) {
                $rowText = collect($row)
                    ->map(function ($value, $key) {
                        $value = is_scalar($value) || $value === null
                            ? (string) ($value ?? '--')
                            : json_encode($value, JSON_UNESCAPED_UNICODE);

                        return "{$key}: {$value}";
                    })
                    ->implode(', ');

                $lines[] = '- Dòng ' . ($index + 1) . ': ' . $rowText;
            }

            $lines[] = 'Khi trả lời người dùng, hãy ưu tiên dữ liệu trong phần SQL tự động này vì đây là kết quả truy vấn trực tiếp từ CSDL thật.';

            return implode("\n", $lines);
        } catch (\Throwable $exception) {
            $this->updateAssistantProgress(
                teacherId: $teacherId,
                requestId: $requestId,
                stage: 'sql_exception',
                title: 'Lỗi khi tạo hoặc chạy SQL',
                detail: $exception->getMessage()
            );

            return implode("\n", [
                'Kết quả truy vấn SQL tự động:',
                '- Có lỗi khi tạo hoặc chạy truy vấn SQL tự động.',
                '- Lỗi: ' . $exception->getMessage(),
            ]);
        }
    }

    private function buildAllowedDatabaseSchemaContext(): string
    {
        $allowedTables = $this->allowedSqlTables();

        $hiddenColumns = [
            'password',
            'password_hash',
            'remember_token',
            'email_verified_at',
            'two_factor_secret',
            'two_factor_recovery_codes',
        ];

        $lines = [];
        $lines[] = 'Các bảng/column AI được phép dùng để tạo SELECT:';

        foreach ($allowedTables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $columns = collect(Schema::getColumnListing($table))
                ->reject(fn($column) => in_array($column, $hiddenColumns, true))
                ->values()
                ->implode(', ');

            $lines[] = "- {$table}: {$columns}";
        }

        $lines[] = '';
        $lines[] = 'Quan hệ chính:';
        $lines[] = '- exams.teacher_id = users.id';
        $lines[] = '- exam_codes.exam_id = exams.id';
        $lines[] = '- answer_keys.exam_code_id = exam_codes.id';
        $lines[] = '- answer_keys.exam_id = exams.id';
        $lines[] = '- exam_groups.exam_id = exams.id';
        $lines[] = '- submissions.teacher_id = users.id';
        $lines[] = '- submissions.exam_id = exams.id';
        $lines[] = '- submissions.exam_code_id = exam_codes.id';
        $lines[] = '- submissions.exam_group_id = exam_groups.id';
        $lines[] = '- submissions.submission_batch_id = submission_batches.id';
        $lines[] = '- submission_batches.teacher_id = users.id';
        $lines[] = '- submission_batches.exam_id = exams.id';
        $lines[] = '- submission_batches.exam_code_id = exam_codes.id';
        $lines[] = '- submission_batches.exam_group_id = exam_groups.id';
        $lines[] = '- submission_artifacts.submission_id = submissions.id';
        $lines[] = '- submission_review_logs.submission_id = submissions.id';
        $lines[] = '- school_students.student_code_key có thể khớp submissions.student_code_key nếu hai cột này tồn tại.';
        $lines[] = '- Nếu cần tìm tên sinh viên, ưu tiên submissions.student_name; nếu rỗng thì join school_students bằng student_code_key hoặc student_code.';

        return implode("\n", $lines);
    }

    private function sqlPlannerPrompt(int $teacherId, string $schemaContext): string
    {
        $extraPrompt = (string) $this->settingValue(
            'assistant_sql_planner_prompt_extra',
            $this->defaultSqlPlannerPromptExtra()
        );

        return <<<PROMPT
Bạn là bộ lập kế hoạch SQL read-only cho hệ thống OptiMark OMR.

Nhiệm vụ:
- Đọc câu hỏi của giảng viên.
- Dựa vào schema được cung cấp, tạo đúng 1 câu SQL SELECT để Laravel chạy.
- Chỉ trả về JSON hợp lệ, không giải thích, không Markdown.

Bắt buộc an toàn:
- Chỉ được tạo SELECT.
- Không được tạo INSERT, UPDATE, DELETE, DROP, ALTER, TRUNCATE, CREATE, REPLACE, GRANT, REVOKE.
- Không được dùng UNION.
- Chỉ dùng đúng 1 câu SELECT phẳng: KHÔNG dùng subquery/truy vấn con lồng nhau.
- KHÔNG dùng toán tử OR (chỉ dùng AND) để điều kiện lọc theo giảng viên luôn có hiệu lực.
- Chỉ nối bảng bằng JOIN ... ON ... tường minh; KHÔNG nối bảng bằng dấu phẩy và KHÔNG self-join (không tham chiếu cùng một bảng hai lần).
- Không được dùng information_schema, mysql, performance_schema.
- Không được truy vấn password, remember_token, secret, token.
- Chỉ dùng các bảng/column trong schema.
- Luôn LIMIT tối đa 20.
- Không dùng dấu ; trừ khi là dấu kết thúc cuối câu.

Bắt buộc phân quyền:
- teacher_id hiện tại là: {$teacherId}
- Mọi truy vấn phải lọc dữ liệu thuộc teacher_id hiện tại.
- Nếu truy vấn bảng submissions, phải có điều kiện submissions.teacher_id = {$teacherId}.
- Nếu truy vấn bảng exams, phải có điều kiện exams.teacher_id = {$teacherId}.
- Nếu truy vấn exam_codes, answer_keys hoặc exam_groups, phải JOIN exams và có exams.teacher_id = {$teacherId}.
- Nếu truy vấn submission_batches, phải có submission_batches.teacher_id = {$teacherId}.
- Nếu truy vấn submission_artifacts hoặc submission_review_logs, phải JOIN submissions và có submissions.teacher_id = {$teacherId}.
- Nếu truy vấn school_students, phải JOIN submissions bằng student_code_key hoặc student_code và có submissions.teacher_id = {$teacherId}.
- Không được truy vấn toàn bộ school_students độc lập vì đó là kho chung.

Gợi ý nghiệp vụ:
- Tìm sinh viên theo tên/MSSV: dùng submissions.student_code, submissions.student_name, school_students.full_name nếu có join.
- Tìm bài chấm: dùng submissions.id, score, status, correct_count, wrong_count, blank_count, multiple_count, graded_at.
- Tìm kỳ thi: dùng exams.subject_code, exams.subject_name.
- Tìm nhóm thi: dùng exam_groups.group_name, results_published_at.
- Tìm mã đề: dùng exam_codes.code.
- Nếu người dùng hỏi "điểm trên X", "điểm dưới X", "điểm bằng X", phải truy vấn submissions.score theo điều kiện điểm và KHÔNG tự thêm status = 'graded'.
- Không được tự lọc status = 'graded' trừ khi người dùng nói rõ "chỉ bài graded" hoặc "đã chấm bình thường".
- Các bài có score vẫn được tính dù status là warning, reviewed hoặc manual_review.
- Câu "bài thi điểm trên 2" nghĩa là tìm trong bảng submissions với submissions.score > 2.
- Khi trả submission_id, Laravel có route xem bài: /teacher/grading/{submission_id}.
- Khi trả exam_id, Laravel có route xem kỳ thi: /teacher/exams/{exam_id}.

Quy tắc bổ sung do Admin cấu hình:
{$extraPrompt}

Schema:
{$schemaContext}

Định dạng JSON bắt buộc:
{
  "should_query": true,
  "sql": "SELECT ... LIMIT 20",
  "reason": "lý do ngắn"
}

Nếu không cần query:
{
  "should_query": false,
  "sql": "",
  "reason": "không cần truy vấn"
}
PROMPT;
    }

    private function parseSqlPlan(string $text): array
    {
        $text = trim($text);

        if (preg_match('/```(?:json)?(.*?)```/is', $text, $matches)) {
            $text = trim($matches[1]);
        }

        if (preg_match('/\{.*\}/s', $text, $matches)) {
            $text = $matches[0];
        }

        $decoded = json_decode($text, true);

        if (!is_array($decoded)) {
            return [
                'should_query' => false,
                'sql' => '',
                'reason' => 'AI không trả JSON hợp lệ.',
            ];
        }

        return [
            'should_query' => (bool) ($decoded['should_query'] ?? false),
            'sql' => (string) ($decoded['sql'] ?? ''),
            'reason' => (string) ($decoded['reason'] ?? ''),
        ];
    }

    private function validateAiSql(string $sql, int $teacherId): ?string
    {
        $sql = trim($sql);

        if ($sql === '') {
            return 'SQL rỗng.';
        }

        $normalized = preg_replace('/\s+/u', ' ', mb_strtolower($sql));
        $normalizedNoBacktick = str_replace('`', '', $normalized);

        // Bỏ nội dung trong dấu nháy để việc dò từ khóa không bị đánh lừa bởi dữ liệu
        // (ví dụ tên sinh viên có chữ "or", "delete", hay chuỗi chứa dấu ";").
        $stripped = preg_replace("/'[^']*'/", "''", $normalizedNoBacktick);
        $stripped = preg_replace('/"[^"]*"/', '""', (string) $stripped);
        $stripped = is_string($stripped) ? $stripped : $normalizedNoBacktick;

        if (!str_starts_with($stripped, 'select ')) {
            return 'Chỉ cho phép SELECT.';
        }

        // Chỉ cho đúng 1 SELECT: chặn subquery/derived table có thể lách điều kiện lọc theo giảng viên
        // (ví dụ: ... WHERE score > (SELECT MAX(score) FROM submissions) — phần con không bị scope).
        if (preg_match_all('/\bselect\b/i', $stripped) > 1) {
            return 'Không cho phép truy vấn con (subquery). Chỉ dùng 1 câu SELECT phẳng.';
        }

        // Chặn OR: tránh mẫu "teacher_id = X OR 1=1" vô hiệu hóa điều kiện lọc theo giảng viên.
        if (preg_match('/\bor\b/i', $stripped) || str_contains($stripped, '||')) {
            return 'Không cho phép toán tử OR để tránh vượt qua điều kiện lọc theo giảng viên.';
        }

        // Chặn comma-join kiểu cũ (FROM a, b): chỉ cho JOIN tường minh để kiểm soát phạm vi.
        // Comma-join có thể tạo bảng thứ hai KHÔNG được scope mà regex bảng không phát hiện.
        if (preg_match('/\bfrom\b(.*?)(?:\bwhere\b|\bgroup\s+by\b|\border\s+by\b|\bhaving\b|\blimit\b|$)/is', $stripped, $fromRegion)) {
            if (str_contains($fromRegion[1], ',')) {
                return 'Không cho phép nối bảng bằng dấu phẩy (comma-join). Hãy dùng JOIN ... ON ... tường minh.';
            }
        }

        $forbiddenPatterns = [
            '/\binsert\b/i',
            '/\bupdate\b/i',
            '/\bdelete\b/i',
            '/\bdrop\b/i',
            '/\balter\b/i',
            '/\btruncate\b/i',
            '/\bcreate\b/i',
            '/\breplace\b/i',
            '/\bgrant\b/i',
            '/\brevoke\b/i',
            '/\bunion\b/i',
            '/\binformation_schema\b/i',
            '/\bperformance_schema\b/i',
            '/\bmysql\b/i',
            '/--/i',
            '/\/\*/i',
            '/;\s*\S+/i',
            '/\bpassword\b/i',
            '/\bremember_token\b/i',
            '/\bsecret\b/i',
            '/\btoken\b/i',
        ];

        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $stripped)) {
                return 'SQL chứa từ khóa hoặc mẫu bị cấm.';
            }
        }

        preg_match_all('/\b(?:from|join)\s+([a-zA-Z0-9_]+)/i', $stripped, $tableMatches);

        $rawTables = collect($tableMatches[1] ?? [])
            ->map(fn($table) => strtolower($table));

        $usedTables = $rawTables->unique()->values();

        if ($usedTables->count() === 0) {
            return 'Không xác định được bảng trong SQL.';
        }

        // Chặn self-join (cùng một bảng xuất hiện nhiều lần): chỉ cần 1 alias có teacher_id là
        // "qua" được kiểm tra scope, trong khi alias còn lại vẫn đọc dữ liệu của giảng viên khác.
        if ($rawTables->count() !== $usedTables->count()) {
            return 'Không cho phép tham chiếu cùng một bảng nhiều lần (self-join) trong SQL của trợ lý.';
        }

        foreach ($usedTables as $table) {
            if (!in_array($table, $this->allowedSqlTables(), true)) {
                return "Bảng {$table} không nằm trong whitelist cho Teacher Assistant.";
            }
        }

        $aliases = $this->sqlTableAliases($normalizedNoBacktick, $usedTables->all());
        $used = $usedTables->all();

        if (in_array('submissions', $used, true) && !$this->sqlHasQualifiedTeacherScope($normalizedNoBacktick, $aliases['submissions'] ?? ['submissions'], $teacherId)) {
            return "Thiếu điều kiện lọc submissions.teacher_id = {$teacherId}.";
        }

        if (in_array('exams', $used, true) && !$this->sqlHasQualifiedTeacherScope($normalizedNoBacktick, $aliases['exams'] ?? ['exams'], $teacherId)) {
            return "Thiếu điều kiện lọc exams.teacher_id = {$teacherId}.";
        }

        if (in_array('submission_batches', $used, true) && !$this->sqlHasQualifiedTeacherScope($normalizedNoBacktick, $aliases['submission_batches'] ?? ['submission_batches'], $teacherId)) {
            return "Thiếu điều kiện lọc submission_batches.teacher_id = {$teacherId}.";
        }

        $examOwnedTables = ['exam_codes', 'answer_keys', 'exam_groups'];
        if (count(array_intersect($used, $examOwnedTables)) > 0) {
            if (!in_array('exams', $used, true)) {
                return 'Truy vấn exam_codes/answer_keys/exam_groups phải JOIN exams để lọc đúng giảng viên.';
            }

            if (!$this->sqlHasQualifiedTeacherScope($normalizedNoBacktick, $aliases['exams'] ?? ['exams'], $teacherId)) {
                return "Thiếu điều kiện lọc exams.teacher_id = {$teacherId} cho dữ liệu kỳ thi.";
            }
        }

        $submissionOwnedTables = ['submission_artifacts', 'submission_review_logs', 'school_students'];
        if (count(array_intersect($used, $submissionOwnedTables)) > 0) {
            if (!in_array('submissions', $used, true)) {
                return 'Truy vấn submission_artifacts/submission_review_logs/school_students phải JOIN submissions để lọc đúng giảng viên.';
            }

            if (!$this->sqlHasQualifiedTeacherScope($normalizedNoBacktick, $aliases['submissions'] ?? ['submissions'], $teacherId)) {
                return "Thiếu điều kiện lọc submissions.teacher_id = {$teacherId} cho dữ liệu bài chấm/sinh viên.";
            }
        }

        if (
            !in_array('submissions', $used, true)
            && !in_array('exams', $used, true)
            && !in_array('submission_batches', $used, true)
        ) {
            return 'SQL chưa gắn với bảng dữ liệu thuộc giảng viên hiện tại.';
        }

        return null;
    }

    private function sqlTableAliases(string $normalizedSql, array $tables): array
    {
        $aliases = [];

        foreach ($tables as $table) {
            $table = strtolower($table);
            $aliases[$table] = [$table];

            $pattern = '/\b(?:from|join)\s+' . preg_quote($table, '/') . '(?:\s+(?:as\s+)?([a-z_][a-z0-9_]*))?/i';

            if (preg_match_all($pattern, $normalizedSql, $matches)) {
                foreach ($matches[1] ?? [] as $alias) {
                    $alias = strtolower(trim((string) $alias));

                    if ($alias !== '' && !in_array($alias, ['on', 'where', 'join', 'left', 'right', 'inner', 'outer', 'cross'], true)) {
                        $aliases[$table][] = $alias;
                    }
                }
            }

            $aliases[$table] = array_values(array_unique($aliases[$table]));
        }

        return $aliases;
    }

    private function sqlHasQualifiedTeacherScope(string $normalizedSql, array $qualifiers, int $teacherId): bool
    {
        $id = preg_quote((string) $teacherId, '/');

        foreach ($qualifiers as $qualifier) {
            $qualifier = preg_quote(strtolower($qualifier), '/');

            $patterns = [
                "/\b{$qualifier}\.teacher_id\s*=\s*{$id}\b/i",
                "/\b{$qualifier}\.teacher_id\s*=\s*'{$id}'/i",
                "/\b{$qualifier}\.teacher_id\s*=\s*\"{$id}\"/i",
            ];

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $normalizedSql)) {
                    return true;
                }
            }
        }

        return false;
    }
    private function ensureSqlLimit(string $sql): string
    {
        $sql = trim($sql);
        $sql = rtrim($sql, ';');

        if (!preg_match('/\blimit\s+\d+/i', $sql)) {
            return $sql . ' LIMIT 20';
        }

        $result = preg_replace_callback('/\blimit\s+(\d+)/i', function ($matches) {
            $limit = min((int) $matches[1], 20);

            return "LIMIT {$limit}";
        }, $sql);

        return $result ?: $sql;
    }

    private function allowedSqlTables(): array
    {
        return [
            'school_students',
            'exams',
            'exam_codes',
            'answer_keys',
            'exam_groups',
            'submission_batches',
            'submissions',
            'submission_artifacts',
            'submission_review_logs',
        ];
    }

    private function recentWarningSubmissions(int $teacherId): Collection
    {
        $selects = [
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
            $selects[] = 'submissions.multiple_count';
        }

        return DB::table('submissions')
            ->leftJoin('exams', 'submissions.exam_id', '=', 'exams.id')
            ->leftJoin('exam_groups', 'submissions.exam_group_id', '=', 'exam_groups.id')
            ->leftJoin('exam_codes', 'submissions.exam_code_id', '=', 'exam_codes.id')
            ->where('submissions.teacher_id', $teacherId)
            ->whereIn('submissions.status', ['warning', 'manual_review'])
            ->select($selects)
            ->latest('submissions.graded_at')
            ->limit(10)
            ->get();
    }

    private function extractAssistantKeywords(string $message): array
    {
        $message = trim($message);

        $keywords = [];

        preg_match_all('/\d{6,15}/u', $message, $numberMatches);

        foreach ($numberMatches[0] ?? [] as $number) {
            $keywords[] = $number;
        }

        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $message);
        $clean = preg_replace('/\s+/u', ' ', (string) $clean);
        $clean = trim((string) $clean);

        $stopWords = [
            'tìm',
            'kiếm',
            'giúp',
            'tôi',
            'cho',
            'xem',
            'sinh',
            'viên',
            'mssv',
            'mã',
            'số',
            'có',
            'không',
            'ở',
            'trong',
            'hệ',
            'thống',
            'bài',
            'điểm',
            'kết',
            'quả',
            'link',
            'mở',
            'đâu',
            'nào',
            'là',
            'của',
            'theo',
            'với',
            'và',
            'thi',
            'kỳ',
            'nhóm',
        ];

        $words = collect(explode(' ', mb_strtolower($clean)))
            ->filter(fn($word) => mb_strlen($word) >= 2)
            ->reject(fn($word) => in_array($word, $stopWords, true))
            ->values();

        if ($words->count() >= 2) {
            $keywords[] = $words->implode(' ');
        }

        foreach ($words as $word) {
            if (mb_strlen($word) >= 4) {
                $keywords[] = $word;
            }
        }

        return collect($keywords)
            ->map(fn($keyword) => trim((string) $keyword))
            ->filter()
            ->unique()
            ->take(10)
            ->values()
            ->all();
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
        if (str_starts_with($model, 'local')) {
            return 0.0;
        }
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

    public function progress(Request $request, string $requestId): JsonResponse
    {
        $teacher = $request->user();

        if (!$teacher?->hasRole('teacher')) {
            abort(403);
        }

        if (!preg_match('/^[A-Za-z0-9_-]{8,100}$/', $requestId)) {
            abort(404);
        }

        $data = Cache::get($this->assistantProgressKey((int) $teacher->id, $requestId), [
            'stage' => 'waiting',
            'title' => 'Đang chờ xử lý',
            'detail' => 'Chưa có tiến độ.',
            'events' => [],
            'done' => false,
        ]);

        return response()->json($data);
    }

    private function assistantProgressKey(int $teacherId, string $requestId): string
    {
        return "teacher_assistant_progress:{$teacherId}:{$requestId}";
    }

    private function updateAssistantProgress(
        int $teacherId,
        ?string $requestId,
        string $stage,
        string $title,
        string $detail = '',
        bool $done = false
    ): void {
        if (!$requestId) {
            return;
        }

        $key = $this->assistantProgressKey($teacherId, $requestId);

        $current = Cache::get($key, [
            'events' => [],
        ]);

        $events = $current['events'] ?? [];

        $events[] = [
            'time' => now()->format('H:i:s'),
            'stage' => $stage,
            'title' => $title,
            'detail' => $detail,
        ];

        $events = array_slice($events, -30);

        Cache::put($key, [
            'stage' => $stage,
            'title' => $title,
            'detail' => $detail,
            'events' => $events,
            'done' => $done,
            'updated_at' => now()->format('H:i:s'),
        ], now()->addMinutes(10));
    }
}

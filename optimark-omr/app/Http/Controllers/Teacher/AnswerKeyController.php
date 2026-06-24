<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\SaveAnswerKeyRequest;
use App\Http\Requests\Teacher\ScanAnswerKeyRequest;
use App\Models\AnswerKey;
use App\Models\ExamCode;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use App\Support\ExamStatusUpdater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class AnswerKeyController extends Controller
{
    public function edit(Request $request, ExamCode $examCode): View
    {
        $this->ensurePermission($request, 'answer_key.manage');

        $examCode->load(['exam.teacher']);

        $this->ensureOwner($request, $examCode);

        $existingAnswers = $examCode->answerKeys()
            ->pluck('correct_option', 'question_number')
            ->toArray();

        return view('teacher.answer-keys.edit', compact('examCode', 'existingAnswers'));
    }

    public function update(SaveAnswerKeyRequest $request, ExamCode $examCode): RedirectResponse
    {
        $examCode->load('exam');

        $this->ensureOwner($request, $examCode);

        $answers = $request->validated('answers');
        $exam = $examCode->exam;

        $oldAnswers = $examCode->answerKeys()
            ->orderBy('question_number')
            ->pluck('correct_option', 'question_number')
            ->toArray();

        foreach ($answers as $questionNumber => $correctOption) {
            AnswerKey::updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'question_number' => (int) $questionNumber,
                ],
                [
                    'correct_option' => $correctOption,
                    'updated_by' => $request->user()->id,
                    'created_by' => $request->user()->id,
                ]
            );
        }

        $examCode->loadCount('answerKeys');

        SystemLogWriter::write(
            'exam',
            'answer_key_update',
            "Cập nhật đáp án cho mã đề {$examCode->code}.",
            $examCode,
            [
                'exam_id' => $exam->id,
                'exam_code_id' => $examCode->id,
                'exam_code' => $examCode->code,
                'answers' => $oldAnswers,
            ],
            [
                'exam_id' => $exam->id,
                'exam_code_id' => $examCode->id,
                'exam_code' => $examCode->code,
                'answer_count' => $examCode->answer_keys_count,
                'answers' => $answers,
            ]
        );

        ExamStatusUpdater::update($exam);

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã lưu đáp án cho mã đề ' . $examCode->code . ' thành công.');
    }

    public function scanAi(ScanAnswerKeyRequest $request, ExamCode $examCode)
    {
        $examCode->load('exam');

        $this->ensureOwner($request, $examCode);

        $aiUrl = rtrim(config('services.omr_ai.url'), '/');

        if (!$aiUrl) {
            SystemLogWriter::write(
                'exam',
                'answer_key_scan_failed',
                "Quét đáp án AI thất bại cho mã đề {$examCode->code}: chưa cấu hình AI Server.",
                $examCode,
                [],
                [
                    'reason' => 'missing_ai_server_url',
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                ]
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Chưa cấu hình địa chỉ AI Server.',
            ], 500);
        }

        try {
            $file = $request->file('image');

            $response = Http::timeout(60)
                ->attach(
                    'image',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName()
                )
                ->post($aiUrl . '/api/scan-answer-key', [
                    'exam_code' => $examCode->code,
                    'question_count' => $examCode->exam->question_count,
                ]);

            if (!$response->successful()) {
                SystemLogWriter::write(
                    'exam',
                    'answer_key_scan_failed',
                    "AI Server xử lý thất bại khi quét đáp án mã đề {$examCode->code}.",
                    $examCode,
                    [],
                    [
                        'reason' => 'ai_server_failed',
                        'status_code' => $response->status(),
                        'exam_id' => $examCode->exam_id,
                        'exam_code_id' => $examCode->id,
                        'exam_code' => $examCode->code,
                        'original_filename' => $file->getClientOriginalName(),
                    ]
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'AI Server xử lý thất bại.',
                ], 500);
            }

            $payload = $response->json();

            $warnings = $payload['warnings'] ?? [];
            $warningCount = count($warnings);

            $message = $warningCount > 0
                ? "AI đã quét xong nhưng có {$warningCount} cảnh báo. Vui lòng kiểm tra lại trước khi lưu."
                : 'Đã quét AI thành công. Vui lòng kiểm tra lại trước khi lưu.';

            SystemLogWriter::write(
                'exam',
                'answer_key_scan',
                "Quét đáp án AI cho mã đề {$examCode->code}.",
                $examCode,
                [],
                [
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'question_count' => $examCode->exam->question_count,
                    'answer_count' => count($payload['answers'] ?? []),
                    'warning_count' => $warningCount,
                    'warnings' => $warnings,
                    'original_filename' => $file->getClientOriginalName(),
                ]
            );

            return response()->json([
                'status' => 'success',
                'answers' => $payload['answers'] ?? [],
                'warnings' => $warnings,
                'exam_code' => $payload['exam_code'] ?? null,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            SystemLogWriter::write(
                'exam',
                'answer_key_scan_failed',
                "Không thể kết nối AI Server khi quét đáp án mã đề {$examCode->code}.",
                $examCode,
                [],
                [
                    'reason' => 'connection_error',
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'error' => $e->getMessage(),
                ]
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối AI Server: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }

    private function ensureOwner(Request $request, ExamCode $examCode): void
    {
        if ((int) $examCode->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác với mã đề này.');
        }
    }
}

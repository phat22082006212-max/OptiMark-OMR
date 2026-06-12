<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\SaveAnswerKeyRequest;
use App\Models\AnswerKey;
use App\Models\ExamCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\Teacher\ScanAnswerKeyRequest;
use Illuminate\Support\Facades\Http;

class AnswerKeyController extends Controller
{
    public function edit(Request $request, ExamCode $examCode): View
    {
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

        $answers = $request->validated('answers');
        $exam = $examCode->exam;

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

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã lưu đáp án cho mã đề ' . $examCode->code . ' thành công.');
    }

    public function scanAi(ScanAnswerKeyRequest $request, ExamCode $examCode)
    {
        $examCode->load('exam');

        $aiUrl = rtrim(config('services.omr_ai.url'), '/');

        if (!$aiUrl) {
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

            return response()->json([
                'status' => 'success',
                'answers' => $payload['answers'] ?? [],
                'warnings' => $warnings,
                'exam_code' => $payload['exam_code'] ?? null,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối AI Server: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function ensureOwner(Request $request, ExamCode $examCode): void
    {
        if ((int) $examCode->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác với mã đề này.');
        }
    }
}

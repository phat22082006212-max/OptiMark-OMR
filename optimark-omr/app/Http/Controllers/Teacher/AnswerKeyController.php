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
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function importExcel(Request $request, ExamCode $examCode)
    {
        $this->ensurePermission($request, 'answer_key.manage');

        $examCode->load('exam');

        $this->ensureOwner($request, $examCode);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [], [
            'file' => 'tệp Excel',
        ]);

        $questionCount = (int) $examCode->exam->question_count;

        try {
            $file = $request->file('file');

            $spreadsheet = IOFactory::load($file->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

            $answers = [];
            $warnings = [];

            $normalizeOption = function ($value): string {
                $letters = preg_replace('/[^A-Za-z]/u', '', (string) $value);

                if ($letters === null || mb_strlen($letters) !== 1) {
                    return '';
                }

                $upper = strtoupper($letters);

                return in_array($upper, ['A', 'B', 'C', 'D'], true) ? $upper : '';
            };

            $numberFrom = function ($value): int {
                return (int) preg_replace('/\D/', '', (string) $value);
            };

            $hasQuestionColumn = false;

            foreach ($rows as $row) {
                if ($numberFrom($row[0] ?? '') > 0 && $normalizeOption($row[1] ?? '') !== '') {
                    $hasQuestionColumn = true;
                    break;
                }
            }

            if ($hasQuestionColumn) {
                $modeLabel = 'theo cột số câu';

                foreach ($rows as $row) {
                    $questionRaw = trim((string) ($row[0] ?? ''));
                    $optionRaw = trim((string) ($row[1] ?? ''));

                    if ($questionRaw === '' && $optionRaw === '') {
                        continue;
                    }

                    $questionNumber = $numberFrom($questionRaw);

                    if ($questionNumber <= 0) {
                        continue;
                    }

                    if ($questionNumber > $questionCount) {
                        $warnings[] = [
                            'type' => 'range',
                            'question' => $questionNumber,
                            'message' => "Vượt quá số câu của đề ({$questionCount} câu), đã bỏ qua.",
                        ];
                        continue;
                    }

                    $option = $normalizeOption($optionRaw);

                    if ($option === '') {
                        $warnings[] = [
                            'type' => 'blank',
                            'question' => $questionNumber,
                            'message' => 'Chưa có đáp án hợp lệ (A/B/C/D).',
                        ];
                        continue;
                    }

                    if (isset($answers[$questionNumber]) && $answers[$questionNumber] !== $option) {
                        $warnings[] = [
                            'type' => 'duplicate',
                            'question' => $questionNumber,
                            'message' => 'Câu này lặp lại với đáp án khác nhau, hệ thống giữ giá trị đầu tiên.',
                        ];
                        continue;
                    }

                    $answers[$questionNumber] = $option;
                }
            } else {
                $modeLabel = 'theo số thứ tự hàng';

                $headerOffset = 0;
                $firstCell = trim((string) ($rows[0][0] ?? ''));

                if ($firstCell !== '' && $normalizeOption($firstCell) === '') {
                    $headerOffset = 1;
                }

                foreach ($rows as $index => $row) {
                    $questionNumber = $index - $headerOffset + 1;

                    if ($questionNumber < 1) {
                        continue;
                    }

                    if ($questionNumber > $questionCount) {
                        break;
                    }

                    $cellRaw = trim((string) ($row[0] ?? ''));

                    if ($cellRaw === '') {
                        continue;
                    }

                    $option = $normalizeOption($cellRaw);

                    if ($option === '') {
                        $warnings[] = [
                            'type' => 'invalid',
                            'question' => $questionNumber,
                            'message' => "Ô \"{$cellRaw}\" không phải đáp án A/B/C/D.",
                        ];
                        continue;
                    }

                    $answers[$questionNumber] = $option;
                }
            }

            ksort($answers);

            $importedCount = count($answers);
            $warningCount = count($warnings);

            if ($importedCount === 0) {
                $message = 'Không đọc được đáp án hợp lệ nào từ file. Định dạng hỗ trợ: 2 cột (số câu | A/B/C/D) hoặc 1 cột đáp án theo thứ tự hàng.';
            } elseif ($warningCount > 0) {
                $message = "Đã đọc {$importedCount} đáp án từ Excel ({$modeLabel}), có {$warningCount} dòng cần kiểm tra. Vui lòng xem lại trước khi lưu.";
            } else {
                $message = "Đã đọc {$importedCount} đáp án từ Excel ({$modeLabel}). Vui lòng kiểm tra lại trước khi lưu.";
            }

            SystemLogWriter::write(
                'exam',
                'answer_key_import_excel',
                "Nhập đáp án từ Excel cho mã đề {$examCode->code}.",
                $examCode,
                [],
                [
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'question_count' => $questionCount,
                    'imported_count' => $importedCount,
                    'warning_count' => $warningCount,
                    'mode' => $modeLabel,
                    'original_filename' => $file->getClientOriginalName(),
                ]
            );

            return response()->json([
                'status' => 'success',
                'answers' => $answers,
                'warnings' => $warnings,
                'imported_count' => $importedCount,
                'mode' => $modeLabel,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            SystemLogWriter::write(
                'exam',
                'answer_key_import_excel_failed',
                "Lỗi khi nhập đáp án từ Excel cho mã đề {$examCode->code}.",
                $examCode,
                [],
                [
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'error' => $e->getMessage(),
                ]
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Không đọc được file Excel. Vui lòng kiểm tra lại định dạng tệp.',
            ], 422);
        }
    }

    public function excelTemplate(Request $request, ExamCode $examCode): StreamedResponse
    {
        $this->ensurePermission($request, 'answer_key.manage');

        $examCode->load('exam');

        $this->ensureOwner($request, $examCode);

        $questionCount = (int) $examCode->exam->question_count;

        $existingAnswers = $examCode->answerKeys()
            ->pluck('correct_option', 'question_number')
            ->toArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DapAn');

        $sheet->setCellValue('A1', 'Câu');
        $sheet->setCellValue('B1', 'Đáp án');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(12);

        for ($i = 1; $i <= $questionCount; $i++) {
            $sheet->setCellValue('A' . ($i + 1), $i);
            $sheet->setCellValueExplicit(
                'B' . ($i + 1),
                (string) ($existingAnswers[$i] ?? ''),
                \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
            );
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'mau-dap-an-' . $examCode->code . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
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

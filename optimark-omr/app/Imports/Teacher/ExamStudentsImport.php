<?php

namespace App\Imports\Teacher;

use App\Models\ExamCode;
use App\Models\ExamStudent;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ExamStudentsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public int $importedCount = 0;
    public int $updatedCount = 0;
    public int $skippedCount = 0;

    public array $errors = [];
    public array $warnings = [];

    public function __construct(
        private readonly ExamCode $examCode,
        private readonly int $importedBy
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 2;
            $rowArray = $row->toArray();

            $studentCode = $this->normalizeStudentCode(
                $this->getFirstValue($rowArray, [
                    'mssv',
                    'ma_sv',
                    'ma_sinh_vien',
                    'ma_so_sinh_vien',
                    'student_code',
                    'student_id',
                    'masv',
                ])
            );

            if ($studentCode === '') {
                $this->skippedCount++;
                $this->errors[] = "Dòng {$rowNumber}: thiếu MSSV nên đã bỏ qua.";
                continue;
            }

            $studentName = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'ho_ten',
                    'ho_va_ten',
                    'ten_sinh_vien',
                    'student_name',
                    'name',
                    'ten',
                ])
            );

            if ($studentName === '') {
                $this->warnings[] = "Dòng {$rowNumber}: MSSV {$studentCode} chưa có họ tên.";
            }

            $classGroup = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'lop',
                    'lop_hoc',
                    'class',
                    'class_group',
                    'nhom_lop',
                ])
            );

            $sheetNumber = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'stt',
                    'so_thu_tu',
                    'số_thứ_tự',
                    'sheet_number',
                    'so_bao_danh',
                ])
            );

            $rowExamCode = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'ma_de',
                    'ma_de_thi',
                    'exam_code',
                    'code',
                ])
            );

            if ($rowExamCode !== '' && $rowExamCode !== (string) $this->examCode->code) {
                $this->warnings[] = "Dòng {$rowNumber}: MSSV {$studentCode} có mã đề trong file là {$rowExamCode}, khác mã đề đang import là {$this->examCode->code}.";
            }

            $existing = ExamStudent::query()
                ->where('exam_code_id', $this->examCode->id)
                ->where('student_code', $studentCode)
                ->first();

            ExamStudent::updateOrCreate(
                [
                    'exam_code_id' => $this->examCode->id,
                    'student_code' => $studentCode,
                ],
                [
                    'exam_id' => $this->examCode->exam_id,
                    'student_name' => $studentName !== '' ? $studentName : null,
                    'class_group' => $classGroup !== '' ? $classGroup : null,
                    'sheet_number' => $sheetNumber !== '' ? $sheetNumber : null,
                    'sort_order' => is_numeric($sheetNumber) ? (int) $sheetNumber : ($rowIndex + 1),
                    'imported_by' => $this->importedBy,
                    'imported_at' => now(),
                    'extra_data' => [
                        'source_row' => $rowNumber,
                        'file_exam_code' => $rowExamCode !== '' ? $rowExamCode : null,
                    ],
                ]
            );

            if ($existing) {
                $this->updatedCount++;
            } else {
                $this->importedCount++;
            }
        }
    }

    private function getFirstValue(array $row, array $keys): mixed
    {
        $normalizedRow = [];

        foreach ($row as $key => $value) {
            $normalizedKey = $this->normalizeKey((string) $key);
            $normalizedRow[$normalizedKey] = $value;
        }

        foreach ($keys as $key) {
            $normalizedKey = $this->normalizeKey($key);

            if (array_key_exists($normalizedKey, $normalizedRow)) {
                return $normalizedRow[$normalizedKey];
            }
        }

        return null;
    }

    private function normalizeKey(string $key): string
    {
        $key = Str::ascii($key);
        $key = strtolower($key);
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);
        $key = trim($key, '_');

        return $key;
    }

    private function normalizeStudentCode(mixed $value): string
    {
        $value = $this->normalizeText($value);
        $value = preg_replace('/\s+/', '', $value);

        if (str_contains($value, '.')) {
            $parts = explode('.', $value);

            if (isset($parts[1]) && preg_match('/^0+$/', $parts[1])) {
                $value = $parts[0];
            }
        }

        return strtoupper($value);
    }

    private function normalizeText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) || is_int($value)) {
            return (string) $value;
        }

        return trim((string) $value);
    }
}

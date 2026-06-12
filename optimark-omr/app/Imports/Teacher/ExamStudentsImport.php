<?php

namespace App\Imports\Teacher;

use App\Support\StudentCodeHelper;
use App\Models\ExamCode;
use App\Models\ExamStudent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ExamStudentsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public int $importedCount = 0;
    public int $updatedCount = 0;
    public int $skippedCount = 0;

    public array $errors = [];
    public array $warnings = [];

    private array $matchKeysInFile = [];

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
                    'masv',
                    'ma_sinh_vien',
                    'ma_so_sinh_vien',
                    'ma_so_sv',
                    'student_code',
                    'student_id',
                    'id_sinh_vien',
                ])
            );
            $matchKey = $this->makeStudentCodeMatchKey($studentCode);

            if ($matchKey === '') {
                $this->errors[] = "Dòng {$rowNumber}: MSSV không hợp lệ hoặc không đủ 10 chữ số.";
                $this->skippedCount++;

                continue;
            }

            if (isset($this->matchKeysInFile[$matchKey]) && $this->matchKeysInFile[$matchKey] !== $studentCode) {
                $this->errors[] = "Dòng {$rowNumber}: MSSV {$studentCode} bị trùng 10 số cuối với MSSV {$this->matchKeysInFile[$matchKey]}.";

                $this->skippedCount++;

                continue;
            }

            $existingSameMatchKey = ExamStudent::query()
                ->where('exam_code_id', $this->examCode->id)
                ->get(['student_code'])
                ->first(function ($student) use ($matchKey, $studentCode) {
                    return $this->makeStudentCodeMatchKey($student->student_code) === $matchKey
                        && (string) $student->student_code !== (string) $studentCode;
                });

            if ($existingSameMatchKey) {
                $this->errors[] = "Dòng {$rowNumber}: MSSV {$studentCode} bị trùng 10 số cuối với MSSV {$existingSameMatchKey->student_code} đã có trong danh sách.";

                $this->skippedCount++;

                continue;
            }

            $this->matchKeysInFile[$matchKey] = $studentCode;

            $studentName = $this->normalizeStudentName($rowArray);

            if ($studentName === '') {
                $this->warnings[] = "Dòng {$rowNumber}: MSSV {$studentCode} chưa đọc được họ tên.";
            }

            $dateOfBirth = $this->normalizeDateOfBirth(
                $this->getFirstValue($rowArray, [
                    'ngay_sinh',
                    'ngaysinh',
                    'date_of_birth',
                    'birth_date',
                    'dob',
                    'ngay_thang_nam_sinh',
                ])
            );

            $classGroup = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'lop',
                    'lop_hoc',
                    'ma_lop',
                    'class',
                    'class_group',
                    'nhom_lop',
                    'lop_sinh_hoat',
                    'lop_hoc_phan',
                ])
            );

            $sheetNumber = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'stt',
                    'so_thu_tu',
                    'so_tt',
                    'sheet_number',
                    'so_bao_danh',
                    'sbd',
                ])
            );

            $rowExamCode = $this->normalizeText(
                $this->getFirstValue($rowArray, [
                    'ma_de',
                    'ma_de_thi',
                    'made',
                    'exam_code',
                    'code',
                    'de',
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
                    'date_of_birth' => $dateOfBirth,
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

    private function normalizeStudentName(array $row): string
    {
        $fullName = $this->normalizeText(
            $this->getFirstValue($row, [
                'ho_ten',
                'hoten',
                'ho_va_ten',
                'ho_ten_sinh_vien',
                'ten_sinh_vien',
                'student_name',
                'full_name',
                'name',
            ])
        );

        if ($fullName !== '') {
            return $this->cleanName($fullName);
        }

        $lastNamePart = $this->normalizeText(
            $this->getFirstValue($row, [
                'ho',
                'ho_lot',
                'ho_dem',
                'ho_va_ten_dem',
                'last_name',
                'surname',
            ])
        );

        $firstNamePart = $this->normalizeText(
            $this->getFirstValue($row, [
                'ten',
                'ten_sv',
                'first_name',
                'given_name',
            ])
        );

        return $this->cleanName(trim($lastNamePart . ' ' . $firstNamePart));
    }

    private function cleanName(string $value): string
    {
        $value = preg_replace('/\s+/', ' ', trim($value));

        return $value ?: '';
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

    private function normalizeDateOfBirth(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $formats = [
            'd/m/Y',
            'd-m-Y',
            'd.m.Y',
            'Y-m-d',
            'Y/m/d',
            'm/d/Y',
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);

                if ($date) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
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
    private function makeStudentCodeMatchKey(?string $studentCode): string
    {
        return StudentCodeHelper::matchKey($studentCode);
    }
}

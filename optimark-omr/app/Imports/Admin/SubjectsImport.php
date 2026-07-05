<?php

namespace App\Imports\Admin;

use App\Models\Subject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SubjectsImport
{
    public function import(UploadedFile $file, int $userId): array
    {
        // Cho phép import khối lượng lớn trong một lần mà không bị timeout / thiếu bộ nhớ.
        set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $rows = $this->readFirstSheetRows($file->getRealPath());

        if ($rows->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'File không có dữ liệu học phần.',
                'errors' => [],
            ];
        }

        $headerResult = $this->detectHeaderRow($rows);

        if (!$headerResult) {
            return [
                'ok' => false,
                'message' => 'Không tìm thấy dòng tiêu đề hợp lệ. File cần có Mã học phần và Mã đơn vị.',
                'errors' => [],
            ];
        }

        $headerIndex = $headerResult['row_index'];
        $headerMap = $headerResult['header_map'];
        $headerLabels = $headerResult['header_labels'];

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $filteredOutCount = 0;
        $kh03Count = 0;
        $errorRows = [];

        // BƯỚC 1: Duyệt file, chuẩn hóa & gom dữ liệu vào mảng (chưa ghi DB).
        // Gom theo subject_code để tự loại trùng ngay trong cùng file (dòng sau ghi đè dòng trước).
        $records = [];
        $now = now();

        foreach ($rows->slice($headerIndex + 1)->values() as $index => $row) {
            $sourceRow = $headerIndex + $index + 2;
            $rowArray = $row->toArray();

            $subjectCode = $this->cleanCode($this->valueAt($rowArray, $headerMap['subject_code'] ?? null));
            $subjectName = $this->cleanString($this->valueAt($rowArray, $headerMap['subject_name'] ?? null));
            $unitCode = $this->cleanCode($this->valueAt($rowArray, $headerMap['unit_code'] ?? null));

            if ($subjectCode === '' && $subjectName === '' && $unitCode === '') {
                $skippedCount++;
                continue;
            }

            // KHÔNG còn lọc theo Mã đơn vị (khoa): import tất cả các đơn vị.
            if ($unitCode === 'KH03') {
                $kh03Count++;
            }

            if ($subjectCode === '') {
                $errorRows[] = "Dòng {$sourceRow}: thiếu Mã học phần.";
                $skippedCount++;
                continue;
            }

            if ($subjectName === '') {
                $errorRows[] = "Dòng {$sourceRow}: thiếu Tên học phần cho {$subjectCode}.";
                $skippedCount++;
                continue;
            }

            $records[$subjectCode] = [
                'subject_code' => $subjectCode,
                'subject_name' => $subjectName,
                'short_name' => $this->nullableString($this->valueAt($rowArray, $headerMap['short_name'] ?? null)),
                'credit_count' => $this->cleanCreditCount($this->valueAt($rowArray, $headerMap['credit_count'] ?? null)),
                'department_code' => $this->nullableCode($this->valueAt($rowArray, $headerMap['department_code'] ?? null)),
                'department_name' => $this->nullableString($this->valueAt($rowArray, $headerMap['department_name'] ?? null)),
                'unit_code' => $unitCode !== '' ? $unitCode : null,
                'unit_name' => $this->nullableString($this->valueAt($rowArray, $headerMap['unit_name'] ?? null)),
                'raw_data' => json_encode([
                    'source_row' => $sourceRow,
                    'headers' => $headerLabels,
                    'row' => $this->rowWithHeaders($rowArray, $headerLabels),
                ], JSON_UNESCAPED_UNICODE),
                'imported_by' => $userId,
                'imported_at' => $now,
                // Import lại phải phục hồi bản ghi từng bị xóa mềm (giữ tính idempotent).
                'deleted_at' => null,
            ];
        }

        $allCodes = array_keys($records);

        // BƯỚC 2: Đếm số mới / số cập nhật bằng truy vấn theo lô (kể cả bản ghi đã xóa mềm).
        $existingSet = [];
        foreach (array_chunk($allCodes, 1000) as $codeChunk) {
            foreach (
                Subject::withTrashed()
                    ->whereIn('subject_code', $codeChunk)
                    ->pluck('subject_code') as $code
            ) {
                $existingSet[$code] = true;
            }
        }

        foreach ($allCodes as $code) {
            if (isset($existingSet[$code])) {
                $updatedCount++;
            } else {
                $importedCount++;
            }
        }

        $updateColumns = [
            'subject_name', 'short_name', 'credit_count', 'department_code', 'department_name',
            'unit_code', 'unit_name', 'raw_data', 'imported_by', 'imported_at', 'deleted_at',
        ];

        // BƯỚC 3: Ghi theo LÔ bằng upsert (khóa unique subject_code), mỗi lô bọc trong 1 transaction.
        foreach (array_chunk(array_values($records), 500) as $chunk) {
            DB::transaction(function () use ($chunk, $updateColumns) {
                Subject::upsert($chunk, ['subject_code'], $updateColumns);
            });
        }

        if (($importedCount + $updatedCount) === 0) {
            return [
                'ok' => false,
                'message' => 'Không import được học phần nào. Hãy kiểm tra cột Mã học phần và Tên học phần trong file.',
                'errors' => array_slice($errorRows, 0, 20),
                'stats' => compact('importedCount', 'updatedCount', 'skippedCount', 'filteredOutCount', 'kh03Count'),
            ];
        }

        return [
            'ok' => true,
            'message' => $this->buildSuccessMessage($importedCount, $updatedCount, $filteredOutCount, $skippedCount),
            'errors' => array_slice($errorRows, 0, 20),
            'stats' => compact('importedCount', 'updatedCount', 'skippedCount', 'filteredOutCount', 'kh03Count'),
        ];
    }

    private function buildSuccessMessage(int $importedCount, int $updatedCount, int $filteredOutCount, int $skippedCount): string
    {
        $message = "Đã import mới {$importedCount} học phần.";

        if ($updatedCount > 0) {
            $message .= " Cập nhật {$updatedCount} học phần đã tồn tại.";
        }

        if ($filteredOutCount > 0) {
            $message .= " Bỏ qua {$filteredOutCount} dòng không hợp lệ.";
        }

        if ($skippedCount > 0) {
            $message .= " Bỏ qua {$skippedCount} dòng rỗng hoặc lỗi.";
        }

        return $message;
    }

    private function detectHeaderRow(Collection $rows): ?array
    {
        foreach ($rows->take(30) as $rowIndex => $row) {
            $rowArray = $row->toArray();
            $headerMap = $this->buildHeaderMap($rowArray);

            if (isset($headerMap['subject_code'], $headerMap['unit_code'])) {
                return [
                    'row_index' => (int) $rowIndex,
                    'header_map' => $headerMap,
                    'header_labels' => array_map(fn($value) => trim((string) $value), $rowArray),
                ];
            }
        }

        return null;
    }

    private function buildHeaderMap(array $headerRow): array
    {
        $normalizedHeaders = [];

        foreach ($headerRow as $index => $value) {
            $normalizedHeaders[$index] = $this->normalizeHeader($value);
        }

        return [
            'subject_code' => $this->findHeaderIndex($normalizedHeaders, [
                'ma_hoc_phan',
                'ma_hp',
                'subject_code',
            ]),
            'subject_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ten_hoc_phan',
                'ten_hp',
                'subject_name',
            ]),
            'short_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ten_rut_gon',
                'ten_ngan',
                'short_name',
            ]),
            'credit_count' => $this->findHeaderIndex($normalizedHeaders, [
                'don_vi_hoc_trinh_tin_chi',
                'don_vi_hoc_trinh',
                'so_tin_chi',
                'tin_chi',
                'tc',
                'credit_count',
            ]),
            'department_code' => $this->findHeaderIndex($normalizedHeaders, [
                'ma_bo_mon',
                'department_code',
            ]),
            'department_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ten_bo_mon',
                'department_name',
            ]),
            'unit_code' => $this->findHeaderIndex($normalizedHeaders, [
                'ma_don_vi',
                'unit_code',
            ]),
            'unit_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ten_don_vi',
                'unit_name',
            ]),
        ];
    }

    private function findHeaderIndex(array $normalizedHeaders, array $aliases): ?int
    {
        foreach ($normalizedHeaders as $index => $header) {
            if (in_array($header, $aliases, true)) {
                return (int) $index;
            }
        }

        return null;
    }

    private function normalizeHeader(mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $value = Str::ascii($value);
        $value = mb_strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);

        return trim((string) $value, '_');
    }

    private function readFirstSheetRows(string $filePath): Collection
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($filePath);
        $worksheet = $spreadsheet->getSheet(0);

        $rows = $worksheet->toArray(null, true, true, false);

        return collect($rows)
            ->map(fn($row) => collect($row))
            ->filter(function (Collection $row) {
                return $row
                    ->map(fn($value) => trim((string) $value))
                    ->filter()
                    ->isNotEmpty();
            })
            ->values();
    }

    private function valueAt(array $row, ?int $index): mixed
    {
        if ($index === null) {
            return null;
        }

        return $row[$index] ?? null;
    }

    private function cleanString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return trim(number_format((float) $value, 0, '', ''));
        }

        return trim((string) $value);
    }

    private function nullableString(mixed $value): ?string
    {
        $value = $this->cleanString($value);

        return $value !== '' ? $value : null;
    }

    private function cleanCode(mixed $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', $this->cleanString($value)));
    }

    private function nullableCode(mixed $value): ?string
    {
        $value = $this->cleanCode($value);

        return $value !== '' ? $value : null;
    }

    private function cleanCreditCount(mixed $value): ?int
    {
        $value = $this->cleanString($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/\d+/', $value, $matches) !== 1) {
            return null;
        }

        $creditCount = (int) $matches[0];

        return $creditCount > 0 && $creditCount <= 255 ? $creditCount : null;
    }

    private function rowWithHeaders(array $row, array $headers): array
    {
        $data = [];

        foreach ($row as $index => $value) {
            $header = $headers[$index] ?? "column_{$index}";
            $header = $header !== '' ? $header : "column_{$index}";

            $data[$header] = $value;
        }

        return $data;
    }
}

<?php

namespace App\Exports\Teacher;

use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ResultsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithColumnFormatting, WithStrictNullComparison
{
    private Collection $rows;

    public function __construct(Builder $query)
    {
        $this->rows = $query
            ->with(['exam', 'examCode', 'examGroup'])
            ->latest('graded_at')
            ->get();
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'STT',
            'MSSV',
            'Họ tên',
            'Kỳ thi',
            'Nhóm thi',
            'Mã học phần',
            'Mã đề chấm',
            'Mã đề AI đọc',
            'Điểm',
            'Tổng câu',
            'Số câu đúng',
            'Số câu sai',
            'Số câu trống',
            'Số câu tô đôi',
            'Trạng thái',
            'Cảnh báo',
            'Tên file gốc',
            'Thời gian chấm',
            'Người chấm',
        ];
    }

    public function map($submission): array
    {
        static $index = 0;
        $index++;

        $warnings = $this->normalizeWarnings($submission->warnings);

        $warningText = collect($warnings)
            ->map(function ($warning) {
                if (is_array($warning)) {
                    return $warning['message'] ?? $warning['type'] ?? 'Cảnh báo';
                }

                return (string) $warning;
            })
            ->filter()
            ->implode(' | ');

        return [
            $index,
            (string) $submission->student_code,
            (string) ($submission->student_name ?: ''),
            (string) optional($submission->exam)->subject_name,
            (string) optional($submission->examGroup)->group_name,
            (string) optional($submission->exam)->subject_code,
            (string) optional($submission->examCode)->code,
            (string) ($submission->detected_exam_code ?: ''),
            (float) $submission->score,
            (int) $submission->total_questions,
            (int) $submission->correct_count,
            (int) $submission->wrong_count,
            (int) $submission->blank_count,
            (int) $submission->multiple_count,
            $this->getStatusLabel((string) $submission->status),
            $warningText,
            (string) ($submission->original_filename ?: ''),
            optional($submission->graded_at)->format('d/m/Y H:i:s'),
            (string) ($submission->graded_by ?: ''),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT, // MSSV không bị mất số 0 đầu
            'G' => NumberFormat::FORMAT_TEXT, // Mã đề chấm
            'H' => NumberFormat::FORMAT_TEXT, // Mã đề AI đọc
            'I' => '0.00',                    // Điểm
        ];
    }

    private function normalizeWarnings(array|string|null $warnings): array
    {
        if (is_string($warnings)) {
            $decoded = json_decode($warnings, true);

            return is_array($decoded) ? $decoded : [];
        }

        return is_array($warnings) ? $warnings : [];
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'graded' => 'Đã chấm',
            'warning' => 'Cảnh báo',
            'manual_review' => 'Cần kiểm tra',
            'reviewed' => 'Đã hiệu chỉnh',
            default => $status,
        };
    }
}

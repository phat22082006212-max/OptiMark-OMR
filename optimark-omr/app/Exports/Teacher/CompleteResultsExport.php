<?php

namespace App\Exports\Teacher;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CompleteResultsExport implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting, WithStrictNullComparison, WithStyles
{
    private Collection $rows;
    private Collection $extraSubmissions;
    private mixed $examCode;

    public function __construct(array $completeData)
    {
        $this->rows = $completeData['rows'] ?? collect();
        $this->extraSubmissions = $completeData['extra_submissions'] ?? collect();
        $this->examCode = $completeData['exam_code'] ?? null;
    }

    public function headings(): array
    {
        return [
            'STT',
            'MSSV',
            'Họ tên',
            'Lớp',
            'Mã đề danh sách',
            'Mã đề AI đọc',
            'Điểm',
            'Tổng câu',
            'Số câu đúng',
            'Số câu sai',
            'Số câu trống',
            'Số câu tô đôi',
            'Trạng thái ghép',
            'Trạng thái bài chấm',
            'Ghi chú',
            'Tên file gốc',
            'Thời gian chấm',
        ];
    }

    public function array(): array
    {
        $data = [];
        $orderNumber = 1;

        foreach ($this->rows as $row) {
            $student = $row['student'];
            $submission = $row['submission'];

            $data[] = [
                $student->sheet_number ?: $orderNumber,
                (string) $student->student_code,
                (string) ($student->student_name ?: ''),
                (string) ($student->class_group ?: ''),
                (string) optional($this->examCode)->code,
                $submission ? (string) ($submission->detected_exam_code ?: '') : '',
                $submission ? (float) $submission->score : null,
                $submission ? (int) $submission->total_questions : null,
                $submission ? (int) $submission->correct_count : null,
                $submission ? (int) $submission->wrong_count : null,
                $submission ? (int) $submission->blank_count : null,
                $submission ? (int) $submission->multiple_count : null,
                (string) $row['status_label'],
                $submission ? $this->getSubmissionStatusLabel((string) $submission->status) : '',
                (string) $row['note'],
                $submission ? (string) ($submission->original_filename ?: '') : '',
                $submission ? optional($submission->graded_at)->format('d/m/Y H:i:s') : '',
            ];

            $orderNumber++;
        }

        if ($this->extraSubmissions->count() > 0) {
            $data[] = [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
            ];

            $data[] = [
                'BÀI NGOÀI DANH SÁCH',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Các bài này có MSSV không nằm trong danh sách import của mã đề.',
                '',
                '',
            ];

            foreach ($this->extraSubmissions as $extraSubmission) {
                $data[] = [
                    'Ngoài DS',
                    (string) $extraSubmission->student_code,
                    (string) ($extraSubmission->student_name ?: ''),
                    '',
                    (string) optional($this->examCode)->code,
                    (string) ($extraSubmission->detected_exam_code ?: ''),
                    (float) $extraSubmission->score,
                    (int) $extraSubmission->total_questions,
                    (int) $extraSubmission->correct_count,
                    (int) $extraSubmission->wrong_count,
                    (int) $extraSubmission->blank_count,
                    (int) $extraSubmission->multiple_count,
                    'Bài ngoài danh sách',
                    $this->getSubmissionStatusLabel((string) $extraSubmission->status),
                    'MSSV không nằm trong danh sách sinh viên đã import.',
                    (string) ($extraSubmission->original_filename ?: ''),
                    optional($extraSubmission->graded_at)->format('d/m/Y H:i:s'),
                ];
            }
        }

        return $data;
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT, // MSSV không mất số 0 đầu
            'E' => NumberFormat::FORMAT_TEXT, // Mã đề danh sách
            'F' => NumberFormat::FORMAT_TEXT, // Mã đề AI đọc
            'G' => '0.00',                    // Điểm
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $highestColumn = $sheet->getHighestColumn();

        $sheet->getStyle("A1:{$highestColumn}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$highestColumn}1")->getAlignment()->setWrapText(true);

        $sheet->freezePane('A2');

        return [];
    }

    private function getSubmissionStatusLabel(string $status): string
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

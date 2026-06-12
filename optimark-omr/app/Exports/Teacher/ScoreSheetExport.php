<?php

namespace App\Exports\Teacher;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ScoreSheetExport implements FromArray, WithColumnFormatting, WithEvents, WithStrictNullComparison
{
    private Collection $rows;
    private Collection $extraSubmissions;
    private mixed $examCode;

    private int $lastRow = 7;
    private int $rowsPerPage = 33;
    private ?int $extraStartRow = null;

    public function __construct(array $completeData)
    {
        $this->rows = $completeData['rows'] ?? collect();
        $this->extraSubmissions = $completeData['extra_submissions'] ?? collect();
        $this->examCode = $completeData['exam_code'] ?? null;
    }

    public function array(): array
    {
        $exam = $this->examCode?->exam;

        $subjectCode = (string) data_get($exam, 'subject_code', '');
        $subjectName = (string) data_get($exam, 'subject_name', '');
        $subjectText = trim($subjectName . ($subjectCode !== '' ? " ({$subjectCode})" : ''));

        $classGroupText = $this->getClassGroupText();

        $semester = $this->normalizeSemester(data_get($exam, 'semester', 'II'));

        $academicYear = (string) (
            data_get($exam, 'academic_year')
            ?: data_get($exam, 'school_year')
            ?: '2025-2026'
        );

        $creditCount = (string) (
            data_get($exam, 'credit_count')
            ?: data_get($exam, 'credits')
            ?: ''
        );

        $examDate = $this->formatDate(data_get($exam, 'exam_date'));

        $examShift = (string) (
            data_get($exam, 'exam_shift')
            ?: ''
        );

        $examRoom = (string) (
            data_get($exam, 'exam_room')
            ?: data_get($exam, 'room')
            ?: ''
        );

        $processPercent = data_get($exam, 'process_percent');

        $lecturerName = (string) (
            data_get($exam, 'lecturer_name')
            ?: ''
        );

        $semesterTitle = trim("HỌC KỲ {$semester} NĂM HỌC {$academicYear}");

        $processText = $processPercent !== null && $processPercent !== ''
            ? "%KT {$processPercent} CBGD:"
            : '%KT ... CBGD:';

        $data = [
            [
                'BỘ GIÁO DỤC VÀ ĐÀO TẠO',
                '',
                '',
                '',
                '',
                '',
                'PHIẾU GHI ĐIỂM SINH VIÊN',
                '',
                '',
                '',
                '',
            ],
            [
                'TRƯỜNG ĐẠI HỌC KIÊN GIANG',
                '',
                '',
                '',
                '',
                '',
                $semesterTitle,
                '',
                '',
                '',
                '',
            ],
            [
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
            ],
            [
                'Học phần: ' . ($subjectText ?: '................................'),
                '',
                '',
                '',
                'Nhóm: ' . ($classGroupText ?: '........'),
                '',
                'Số TC: ' . ($creditCount ?: '........'),
                '',
                'Trang 1/1',
                '',
                '',
            ],
            [
                'Ngày thi: ' . ($examDate ?: '..................'),
                '',
                'Ca thi: ' . ($examShift ?: '..................'),
                '',
                'Phòng thi: ' . ($examRoom ?: '..................'),
                '',
                $processText . ' ' . ($lecturerName ?: '..................'),
                '',
                '',
                '',
                '',
            ],
            [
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
            ],
            [
                'STT',
                'MSSV',
                'Họ và tên',
                'Ngày sinh',
                'Lớp',
                'Đ.KT',
                'Đ.Thi',
                'Ký tên',
                'Đề',
                'Số tờ',
                'Ghi chú',
            ],
        ];

        $orderNumber = 1;

        foreach ($this->rows as $row) {
            $student = $row['student'];
            $submission = $row['submission'];

            $note = '';

            if (($row['status'] ?? '') !== 'matched') {
                $note = (string) ($row['status_label'] ?? $row['note'] ?? '');
            }

            $data[] = [
                $student->sheet_number ?: $orderNumber,
                (string) $student->student_code,
                (string) ($student->student_name ?: ''),
                $this->formatDate($student->date_of_birth),
                (string) ($student->class_group ?: ''),
                '',
                $submission ? (float) $submission->score : null,
                '',
                (string) optional($this->examCode)->code,
                '',
                $note,
            ];

            $orderNumber++;
        }

        if ($this->extraSubmissions->count() > 0) {
            $this->extraStartRow = count($data) + 2;

            $data[] = ['', '', '', '', '', '', '', '', '', '', ''];
            $data[] = ['BÀI NGOÀI DANH SÁCH', '', '', '', '', '', '', '', '', '', ''];
            $data[] = ['STT', 'MSSV', 'Họ và tên', 'Ngày sinh', 'Lớp', 'Đ.KT', 'Đ.Thi', 'Ký tên', 'Đề', 'Số tờ', 'Ghi chú'];

            foreach ($this->extraSubmissions as $index => $extraSubmission) {
                $data[] = [
                    $index + 1,
                    (string) $extraSubmission->student_code,
                    (string) ($extraSubmission->student_name ?: ''),
                    '',
                    '',
                    '',
                    (float) $extraSubmission->score,
                    '',
                    (string) ($extraSubmission->detected_exam_code ?: optional($this->examCode)->code),
                    '',
                    'MSSV không nằm trong danh sách import.',
                ];
            }
        }

        $this->lastRow = count($data);

        return $data;
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'D' => NumberFormat::FORMAT_TEXT,
            'G' => '0.0',
            'I' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max($this->lastRow, 7);

                $sheet->setShowGridlines(false);

                $this->mergeTitleCells($sheet);
                $this->applyFontAndAlignment($sheet, $lastRow);
                $this->applyTableBorders($sheet, $lastRow);
                $this->applyColumnSizes($sheet);
                $this->applyRowHeights($sheet, $lastRow);
                $this->applyPrintSettings($sheet, $lastRow);
                $this->applyPageBreaks($sheet);
                $this->styleExtraSection($sheet);
            },
        ];
    }

    private function mergeTitleCells(Worksheet $sheet): void
    {
        $sheet->mergeCells('A1:D1');
        $sheet->mergeCells('A2:D2');
        $sheet->mergeCells('G1:K1');
        $sheet->mergeCells('G2:K2');

        $sheet->mergeCells('A4:D4');
        $sheet->mergeCells('E4:F4');
        $sheet->mergeCells('G4:H4');
        $sheet->mergeCells('I4:K4');

        $sheet->mergeCells('A5:B5');
        $sheet->mergeCells('C5:D5');
        $sheet->mergeCells('E5:F5');
        $sheet->mergeCells('G5:K5');

        if ($this->extraStartRow) {
            $sheet->mergeCells("A{$this->extraStartRow}:K{$this->extraStartRow}");
        }
    }

    private function applyFontAndAlignment(Worksheet $sheet, int $lastRow): void
    {
        $sheet->getStyle("A1:K{$lastRow}")
            ->getFont()
            ->setName('Times New Roman')
            ->setSize(12);

        $sheet->getStyle('A1:K2')
            ->getFont()
            ->setBold(true)
            ->setSize(13);

        $sheet->getStyle('A1:D2')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getStyle('G1:K2')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getStyle('A4:K5')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(false);

        $sheet->getStyle('I4:K4')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getStyle('A7:K7')
            ->getFont()
            ->setBold(true);

        $sheet->getStyle('A7:K7')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $sheet->getStyle("A7:K{$lastRow}")
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $sheet->getStyle("A8:B{$lastRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("D8:K{$lastRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("C8:C{$lastRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getStyle("K8:K{$lastRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function applyTableBorders(Worksheet $sheet, int $lastRow): void
    {
        $sheet->getStyle("A7:K{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
    }

    private function applyColumnSizes(Worksheet $sheet): void
    {
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(26);
        $sheet->getColumnDimension('D')->setWidth(13);
        $sheet->getColumnDimension('E')->setWidth(10);
        $sheet->getColumnDimension('F')->setWidth(8);
        $sheet->getColumnDimension('G')->setWidth(8);
        $sheet->getColumnDimension('H')->setWidth(13);
        $sheet->getColumnDimension('I')->setWidth(7);
        $sheet->getColumnDimension('J')->setWidth(8);
        $sheet->getColumnDimension('K')->setWidth(16);
    }

    private function applyRowHeights(Worksheet $sheet, int $lastRow): void
    {
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(8);
        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->getRowDimension(5)->setRowHeight(24);
        $sheet->getRowDimension(6)->setRowHeight(8);
        $sheet->getRowDimension(7)->setRowHeight(28);

        for ($row = 8; $row <= $lastRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(22);
        }
    }

    private function applyPrintSettings(Worksheet $sheet, int $lastRow): void
    {
        $sheet->freezePane('A8');

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $sheet->getPageMargins()->setTop(0.35);
        $sheet->getPageMargins()->setRight(0.25);
        $sheet->getPageMargins()->setLeft(0.25);
        $sheet->getPageMargins()->setBottom(0.35);

        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 7);
        $sheet->getPageSetup()->setPrintArea("A1:K{$lastRow}");
    }

    private function applyPageBreaks(Worksheet $sheet): void
    {
        $firstDataRow = 8;
        $totalStudentRows = $this->rows->count();

        if ($totalStudentRows > $this->rowsPerPage) {
            for ($i = $this->rowsPerPage; $i < $totalStudentRows; $i += $this->rowsPerPage) {
                $breakRow = $firstDataRow + $i;
                $sheet->setBreak("A{$breakRow}", Worksheet::BREAK_ROW);
            }
        }

        if ($this->extraStartRow) {
            $sheet->setBreak("A{$this->extraStartRow}", Worksheet::BREAK_ROW);
        }
    }

    private function styleExtraSection(Worksheet $sheet): void
    {
        if (!$this->extraStartRow) {
            return;
        }

        $titleRow = $this->extraStartRow;
        $headerRow = $this->extraStartRow + 1;

        $sheet->getStyle("A{$titleRow}:K{$titleRow}")
            ->getFont()
            ->setBold(true)
            ->setSize(12);

        $sheet->getStyle("A{$titleRow}:K{$titleRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("A{$headerRow}:K{$headerRow}")
            ->getFont()
            ->setBold(true);

        $sheet->getStyle("A{$headerRow}:K{$headerRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function getClassGroupText(): string
    {
        $classGroupFromStudents = $this->rows
            ->map(function ($row) {
                return (string) data_get($row, 'student.class_group', '');
            })
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        if ($classGroupFromStudents !== '') {
            return $classGroupFromStudents;
        }

        return (string) (
            data_get($this->examCode?->exam, 'class_group')
            ?: '........'
        );
    }

    private function normalizeSemester(mixed $value): string
    {
        $semester = trim((string) ($value ?: 'II'));

        $semester = str_replace(['Học kỳ', 'HỌC KỲ', 'học kỳ'], '', $semester);
        $semester = trim($semester);

        return $semester !== '' ? $semester : 'II';
    }

    private function formatDate(mixed $value): string
    {
        if (!$value) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        try {
            return Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}

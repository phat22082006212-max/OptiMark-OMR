<?php

namespace App\Exports\Teacher;

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\Submission;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sinh file Word "PHIẾU ĐỐI CHIẾU KẾT QUẢ CHẤM TỪNG CÂU" cho toàn bộ bài thi của
 * một nhóm thi (mỗi bài 1 trang). Cột "Đáp án" và "Hệ thống đọc" được điền sẵn;
 * các cột cần giảng viên tự xác nhận (SV chọn, Đúng, Sai, phần tổng kết, chữ ký)
 * được để trống theo mẫu resources/word-templates/phieu-doi-chieu.docx.
 *
 * Cách hoạt động: tái sử dụng toàn bộ các phần tĩnh của file mẫu (styles, settings,
 * fontTable, sectPr khổ A4...) và chỉ thay nội dung word/document.xml bằng nội dung
 * sinh động, nên không cần thư viện PhpWord.
 */
class ReconciliationSheetWord
{
    /** Bề rộng các cột (dxa) khớp với mẫu: Câu | Đáp án | SV chọn | Hệ thống đọc | Đúng | Sai | Ghi chú */
    private const WIDTHS = [900, 1300, 1300, 1300, 1100, 1100, 2500];

    private const FONT = '<w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/>';

    private const CELL_BORDERS = '<w:tcBorders><w:top w:val="single" w:color="000000" w:sz="4"/><w:left w:val="single" w:color="000000" w:sz="4"/><w:bottom w:val="single" w:color="000000" w:sz="4"/><w:right w:val="single" w:color="000000" w:sz="4"/></w:tcBorders>';

    private const CELL_MAR = '<w:tcMar><w:top w:type="dxa" w:w="8"/><w:left w:type="dxa" w:w="30"/><w:bottom w:type="dxa" w:w="8"/><w:right w:type="dxa" w:w="30"/></w:tcMar>';

    private const TBL_BORDERS = '<w:tblBorders><w:top w:val="single" w:color="auto" w:sz="4"/><w:left w:val="single" w:color="auto" w:sz="4"/><w:bottom w:val="single" w:color="auto" w:sz="4"/><w:right w:val="single" w:color="auto" w:sz="4"/><w:insideH w:val="single" w:color="auto" w:sz="4"/><w:insideV w:val="single" w:color="auto" w:sz="4"/></w:tblBorders>';

    /**
     * @param Collection<int,Submission> $submissions
     * @param array<int,array<int,string>> $answerKeyMap [exam_code_id => [question_number => correct_option]]
     */
    public function __construct(
        private Exam $exam,
        private ExamGroup $group,
        private Collection $submissions,
        private array $answerKeyMap
    ) {
    }

    public function download(string $filename): BinaryFileResponse
    {
        $path = $this->build();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    private function build(): string
    {
        $templatePath = resource_path('word-templates/phieu-doi-chieu.docx');

        if (!is_file($templatePath)) {
            throw new \RuntimeException('Không tìm thấy file mẫu phiếu đối chiếu.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'phieu_doi_chieu_');

        if ($tmp === false || !copy($templatePath, $tmp)) {
            throw new \RuntimeException('Không tạo được file phiếu đối chiếu tạm.');
        }

        $zip = new \ZipArchive();

        if ($zip->open($tmp) !== true) {
            throw new \RuntimeException('Không mở được file mẫu phiếu đối chiếu.');
        }

        $document = $zip->getFromName('word/document.xml');

        if ($document === false) {
            $zip->close();
            throw new \RuntimeException('File mẫu phiếu đối chiếu không hợp lệ.');
        }

        // Giữ nguyên phần đầu (tới hết <w:body>) và phần cuối (từ <w:sectPr> khổ giấy),
        // chỉ thay phần thân giữa bằng nội dung các phiếu sinh động.
        $bodyTagPos = strpos($document, '<w:body');
        $bodyOpenEnd = strpos($document, '>', $bodyTagPos) + 1;
        $prefix = substr($document, 0, $bodyOpenEnd);

        $sectPos = strrpos($document, '<w:sectPr');
        $suffix = substr($document, $sectPos);

        $body = $this->buildBody();

        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $prefix . $body . $suffix);
        $zip->close();

        return $tmp;
    }

    private function buildBody(): string
    {
        $sheets = [];
        $first = true;

        foreach ($this->submissions as $submission) {
            $sheets[] = ($first ? '' : $this->pageBreak()) . $this->buildSheet($submission);
            $first = false;
        }

        return implode('', $sheets);
    }

    private function buildSheet(Submission $submission): string
    {
        $questionCount = (int) ($submission->total_questions ?: $this->exam->question_count);

        $correctMap = $this->answerKeyMap[$submission->exam_code_id]
            ?? ($this->answerKeyMap[$this->group->exam_code_id] ?? []);

        $aiAnswers = $this->normalizeArray($submission->answers);
        $warnings = $this->normalizeArray($submission->warnings);

        // Phân loại cảnh báo: theo từng câu (tô đôi, bỏ trống...) và cảnh báo chung của cả bài
        // (thiếu MSSV, lệch mã đề...) để ghi chú cho phù hợp.
        $multipleQuestions = [];
        $questionWarningLabels = [];
        $generalWarnings = [];

        foreach ($warnings as $warning) {
            if (!is_array($warning)) {
                $text = trim((string) $warning);

                if ($text !== '') {
                    $generalWarnings[] = $text;
                }

                continue;
            }

            $type = (string) ($warning['type'] ?? '');
            $question = $warning['question'] ?? null;

            if ($type === 'multiple' && $question !== null && $question !== '') {
                $multipleQuestions[] = (int) $question;
            }

            if ($question !== null && $question !== '') {
                $questionWarningLabels[(int) $question] = $this->warningLabel($type);
            } else {
                $generalWarnings[] = trim((string) ($warning['message'] ?? $this->warningLabel($type)));
            }
        }

        $generalWarnings = array_values(array_unique(array_filter($generalWarnings)));

        $subjectName = trim((string) $this->exam->subject_name);
        $subjectCode = trim((string) $this->exam->subject_code);
        $subjectText = $subjectName . ($subjectCode !== '' ? " ({$subjectCode})" : '');

        $examCodeText = (string) (optional($submission->examCode)->code
            ?: optional($this->group->examCode)->code
            ?: '');

        // ===== Phần đầu phiếu =====
        $header = $this->paragraph(
            $this->run('PHIẾU ĐỐI CHIẾU KẾT QUẢ CHẤM TỪNG CÂU', ['bold' => true, 'size' => 28]),
            ['jc' => 'center', 'after' => 40]
        );
        $header .= $this->paragraph(
            $this->run('(Giảng viên xác nhận hệ thống đọc đúng/sai so với bài làm thực tế)', ['italic' => true, 'size' => 20]),
            ['jc' => 'center', 'after' => 120]
        );
        $header .= $this->paragraph(
            $this->run('Môn: ', ['bold' => true]) . $this->run($subjectText)
            . $this->run('          ')
            . $this->run('Mã đề: ', ['bold' => true]) . $this->run($examCodeText),
            ['jc' => 'left', 'after' => 40]
        );
        $header .= $this->paragraph(
            $this->run('MSSV: ', ['bold' => true]) . $this->run((string) $submission->student_code)
            . $this->run('          ')
            . $this->run('Họ và tên: ', ['bold' => true]) . $this->run((string) ($submission->student_name ?: '')),
            ['jc' => 'left', 'after' => 40]
        );
        $header .= $this->paragraph(
            $this->run('Số câu: ', ['bold' => true]) . $this->run((string) $questionCount),
            ['jc' => 'left', 'after' => 40]
        );

        if (!empty($generalWarnings)) {
            $header .= $this->paragraph(
                $this->run('Cảnh báo: ', ['bold' => true])
                . $this->run(implode('; ', $generalWarnings)),
                ['jc' => 'left', 'after' => 40]
            );
        }

        $header .= $this->paragraph(
            $this->run('(Hệ thống đã điền sẵn cột SV chọn theo kết quả đọc và đánh dấu Đúng; Thầy/Cô đối chiếu bài thật, chỉ sửa lại ở những câu hệ thống đọc sai.)', ['italic' => true, 'size' => 20]),
            ['jc' => 'left', 'after' => 80]
        );

        // ===== Bảng đối chiếu =====
        $rows = [$this->headerRow()];

        for ($q = 1; $q <= $questionCount; $q++) {
            $correct = strtoupper((string) ($correctMap[$q] ?? $correctMap[(string) $q] ?? ''));

            $aiOption = strtoupper((string) ($aiAnswers[(string) $q] ?? $aiAnswers[$q] ?? ''));

            if (!in_array($aiOption, ['A', 'B', 'C', 'D'], true)) {
                $aiOption = '';
            }

            if (in_array($q, $multipleQuestions, true)) {
                $systemRead = '—';
                $note = 'Tô đôi (không tính điểm)';
            } elseif ($aiOption === '') {
                $systemRead = '—';
                $note = 'Không tô (không tính điểm)';
            } else {
                $systemRead = $aiOption;
                $note = $questionWarningLabels[$q] ?? '';
            }

            // SV chọn = đúng theo hệ thống đọc; mặc định coi hệ thống đọc đúng (đánh X cột Đúng),
            // kể cả câu bỏ trống hoặc tô đôi. Giảng viên chỉ sửa lại ở những câu đọc sai.
            $rows[] = $this->dataRow($q, $correct, $systemRead, $systemRead, 'X', '', $note);
        }

        $table = $this->table($rows);

        // ===== Phần cuối phiếu (để trống cho giảng viên xác nhận) =====
        $footer = $this->paragraph('', ['after' => 60]);
        $footer .= $this->paragraph(
            $this->run('Tổng số câu hệ thống đọc ĐÚNG: ' . $questionCount . '/' . $questionCount
                . '          Số câu đọc SAI: 0          Độ chính xác: 100%'),
            ['jc' => 'left', 'after' => 40]
        );
        $footer .= $this->paragraph(
            $this->run('Ghi chú: Câu không tô hoặc tô đôi không được tính điểm cho sinh viên; câu tô sai (hệ thống đọc đúng) không cần ghi chú.', ['italic' => true, 'size' => 20]),
            ['jc' => 'left', 'after' => 200]
        );
        $footer .= $this->paragraph(
            $this->run('GIẢNG VIÊN XÁC NHẬN', ['bold' => true]),
            ['jc' => 'right', 'after' => 40]
        );
        $footer .= $this->paragraph(
            $this->run('(Ký, ghi rõ họ tên)', ['italic' => true, 'size' => 20]),
            ['jc' => 'right', 'after' => 0]
        );

        return $header . $table . $footer;
    }

    private function headerRow(): string
    {
        $labels = ['Câu', 'Đáp án', 'SV chọn', 'Hệ thống đọc', 'Đúng', 'Sai', 'Ghi chú'];
        $cells = '';

        foreach ($labels as $i => $label) {
            $cells .= $this->cell($label, self::WIDTHS[$i], ['bold' => true, 'shaded' => true]);
        }

        return '<w:tr><w:trPr><w:tblHeader/></w:trPr>' . $cells . '</w:tr>';
    }

    private function dataRow(
        int $question,
        string $correct,
        string $studentChose,
        string $systemRead,
        string $isCorrect,
        string $isWrong,
        string $note
    ): string {
        $w = self::WIDTHS;

        $cells = $this->cell((string) $question, $w[0]);
        $cells .= $this->cell($correct, $w[1]);
        $cells .= $this->cell($studentChose, $w[2]);
        $cells .= $this->cell($systemRead, $w[3]);
        $cells .= $this->cell($isCorrect, $w[4]);
        $cells .= $this->cell($isWrong, $w[5]);
        $cells .= $this->cell($note, $w[6], ['jc' => 'left', 'size' => 19]);

        return '<w:tr>' . $cells . '</w:tr>';
    }

    private function warningLabel(string $type): string
    {
        return match ($type) {
            'multiple' => 'Tô nhiều đáp án',
            'blank' => 'Bỏ trống',
            'missing_student_code' => 'Chưa đọc được MSSV',
            'uncertain_student_code' => 'MSSV đọc lỗi cột',
            'exam_code_mismatch' => 'Sai mã đề',
            'grading_error' => 'Lỗi chấm',
            default => 'Cảnh báo',
        };
    }

    private function table(array $rows): string
    {
        $tblPr = '<w:tblPr><w:tblW w:type="dxa" w:w="9500"/>' . self::TBL_BORDERS . '</w:tblPr>';

        $grid = '<w:tblGrid>' . implode('', array_map(
            fn($width) => '<w:gridCol w:w="' . $width . '"/>',
            self::WIDTHS
        )) . '</w:tblGrid>';

        return '<w:tbl>' . $tblPr . $grid . implode('', $rows) . '</w:tbl>';
    }

    private function cell(string $text, int $width, array $options = []): string
    {
        $jc = $options['jc'] ?? 'center';
        $size = $options['size'] ?? 21;

        $tcPr = '<w:tcPr><w:tcW w:type="dxa" w:w="' . $width . '"/>' . self::CELL_BORDERS;

        if (!empty($options['shaded'])) {
            $tcPr .= '<w:shd w:fill="D9D9D9" w:val="clear"/>';
        }

        $tcPr .= self::CELL_MAR . '<w:vAlign w:val="center"/></w:tcPr>';

        $paragraph = '<w:p><w:pPr><w:spacing w:after="0" w:line="226"/><w:jc w:val="' . $jc . '"/></w:pPr>';

        if ($text !== '') {
            $paragraph .= $this->run($text, ['bold' => !empty($options['bold']), 'size' => $size]);
        }

        $paragraph .= '</w:p>';

        return '<w:tc>' . $tcPr . $paragraph . '</w:tc>';
    }

    private function paragraph(string $runsXml, array $options = []): string
    {
        $jc = $options['jc'] ?? 'left';
        $after = $options['after'] ?? 0;

        $pPr = '<w:pPr><w:spacing w:after="' . $after . '" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $jc . '"/></w:pPr>';

        return '<w:p>' . $pPr . $runsXml . '</w:p>';
    }

    private function run(string $text, array $options = []): string
    {
        $rPr = self::FONT;

        if (!empty($options['bold'])) {
            $rPr .= '<w:b/><w:bCs/>';
        }

        if (!empty($options['italic'])) {
            $rPr .= '<w:i/><w:iCs/>';
        }

        $size = $options['size'] ?? 21;
        $rPr .= '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/>';

        return '<w:r><w:rPr>' . $rPr . '</w:rPr><w:t xml:space="preserve">' . $this->esc($text) . '</w:t></w:r>';
    }

    private function pageBreak(): string
    {
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
    }

    private function normalizeArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}

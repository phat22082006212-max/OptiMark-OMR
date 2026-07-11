@php
    $examGroup = $examGroup ?? null;
    $exam = $examCode->exam ?? ($examGroup->exam ?? null);

    $subjectCode = $exam->subject_code ?? '';
    $subjectName = $exam->subject_name ?? '';
    $subjectText = trim($subjectName . ($subjectCode ? " ({$subjectCode})" : ''));

    $classGroupsFromStudents = collect($rows)
        ->map(fn($row) => $row['student']->class_group ?? '')
        ->filter()
        ->unique()
        ->values()
        ->implode(', ');

    $examGroupText = trim(implode(' - ', array_filter([$examGroup->group_name ?? null])));

    $classGroups = $examGroupText ?: ($classGroupsFromStudents ?: '........');

    $semester = $exam->semester ?? 'II';
    $semester = str_replace(['Học kỳ', 'HỌC KỲ', 'học kỳ'], '', $semester);
    $semester = trim($semester ?: 'II');

    $academicYear = $exam->academic_year ?? ($exam->school_year ?? '2025-2026');

    $creditCount = $exam->credit_count ?? ($exam->credits ?? '');

    $examDate = '';
    $examDateSource = $examGroup->exam_date ?? null;
    if (!empty($examDateSource)) {
        try {
            $examDate = \Carbon\Carbon::parse($examDateSource)->format('d/m/Y');
        } catch (\Throwable $e) {
            $examDate = (string) $examDateSource;
        }
    }

    $examShift = $examGroup->exam_shift ?? '';
    $examRoom = $examGroup->exam_room ?? '';

    $processPercent = $exam->process_percent ?? null;
    $lecturerName = $exam->lecturer_name ?? '';

    $semesterTitle = trim("HỌC KỲ {$semester} NĂM HỌC {$academicYear}");

    $processText = $processPercent !== null && $processPercent !== '' ? "%KT {$processPercent} CBGD:" : '%KT ... CBGD:';

    // Thống kê cho phần chân phiếu
    $submittedCount = collect($rows)->filter(fn($r) => !empty($r['submission']))->count();
    $absentCount = max(0, count($rows) - $submittedCount);

    $rowsPerPage = 33;
    $pages = collect($rows)->chunk($rowsPerPage)->values();
    $totalPages = max(1, $pages->count());
@endphp

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Phiếu ghi điểm</title>

    <style>
        @font-face {
            font-family: "TimesNewRomanCustom";
            src: url("file://{{ public_path('fonts/times-new-roman/times.ttf') }}") format("truetype");
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: "TimesNewRomanCustom";
            src: url("file://{{ public_path('fonts/times-new-roman/timesbd.ttf') }}") format("truetype");
            font-weight: bold;
            font-style: normal;
        }

        @font-face {
            font-family: "TimesNewRomanCustom";
            src: url("file://{{ public_path('fonts/times-new-roman/timesi.ttf') }}") format("truetype");
            font-weight: normal;
            font-style: italic;
        }

        @font-face {
            font-family: "TimesNewRomanCustom";
            src: url("file://{{ public_path('fonts/times-new-roman/timesbi.ttf') }}") format("truetype");
            font-weight: bold;
            font-style: italic;
        }

        @page {
            margin: 9mm 8mm 9mm 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "TimesNewRomanCustom", "DejaVu Serif", serif;
            font-size: 10px;
            color: #000;
            margin: 0;
        }

        .page {
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .top-table td {
            border: none;
            vertical-align: top;
        }

        .school {
            width: 48%;
            text-align: center;
            font-weight: bold;
            line-height: 1.35;
            font-size: 11px;
        }

        .title {
            width: 52%;
            text-align: center;
            font-weight: bold;
            line-height: 1.35;
            font-size: 12px;
        }

        .info-table {
            margin-top: 9px;
            margin-bottom: 7px;
            table-layout: fixed;
        }

        .info-table td {
            border: none;
            padding: 2px 3px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .info-subject {
            width: 44%;
        }

        .info-group {
            width: 13%;
        }

        .info-credit {
            width: 12%;
        }

        .info-page {
            width: 31%;
            text-align: right;
        }

        .score-table th,
        .score-table td {
            border: 1px solid #000;
            padding: 2px 3px;
            vertical-align: middle;
        }

        .score-table th {
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            line-height: 1.15;
        }

        .score-table td {
            height: 20px;
            line-height: 1.15;
        }

        .center {
            text-align: center;
        }

        .left {
            text-align: left;
        }

        .mssv {
            white-space: nowrap;
            font-size: 9.5px;
        }

        .name-cell {
            font-size: 9.5px;
        }

        .note {
            font-size: 8.5px;
            line-height: 1.1;
        }

        /* ==== Chân phiếu theo mẫu chính thức ==== */
        .note-line {
            margin: 8px 0 6px;
            font-size: 10px;
        }

        .footer-table {
            margin-top: 4px;
        }

        .footer-table td {
            border: none;
            vertical-align: top;
            font-size: 10px;
        }

        .summary-cell {
            width: 22%;
            font-weight: normal;
            line-height: 1.9;
            text-align: left;
        }

        .sign-cell {
            text-align: center;
            font-weight: bold;
            height: 52px;
        }

        .sign-cell span {
            font-weight: normal;
            font-size: 9px;
        }

        .sign-row2 {
            padding-top: 10px;
        }
    </style>
</head>

<body>
    @foreach ($pages as $pageIndex => $pageRows)
        @php
            $currentPage = $pageIndex + 1;
        @endphp

        <div class="page">
            <table class="top-table">
                <tr>
                    <td class="school">
                        BỘ GIÁO DỤC VÀ ĐÀO TẠO<br>
                        TRƯỜNG ĐẠI HỌC KIÊN GIANG
                    </td>
                    <td class="title">
                        PHIẾU GHI ĐIỂM SINH VIÊN<br>
                        {{ $semesterTitle }}
                    </td>
                </tr>
            </table>

            <table class="info-table">
                <tr>
                    <td class="info-subject">
                        Học phần: <strong>{{ $subjectText }}</strong>
                    </td>
                    <td class="info-group">
                        Nhóm: {{ $classGroups ?: '........' }}
                    </td>
                    <td class="info-credit">
                        Số TC: {{ $creditCount ?: '........' }}
                    </td>
                    <td class="info-page">
                        Trang {{ $currentPage }}/{{ $totalPages }}
                    </td>
                </tr>
                <tr>
                    <td>
                        Ngày thi: {{ $examDate ?: '..................' }}
                    </td>
                    <td>
                        Ca thi: {{ $examShift ?: '..........' }}
                    </td>
                    <td>
                        Phòng thi: {{ $examRoom ?: '..........' }}
                    </td>
                    <td>
                        {{ $processText }} {{ $lecturerName ?: '..................' }}
                    </td>
                </tr>
            </table>

            <table class="score-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">STT</th>
                        <th style="width: 13%;">MSSV</th>
                        <th style="width: 25%;">Họ và tên</th>
                        <th style="width: 11%;">Ngày sinh</th>
                        <th style="width: 9%;">Lớp</th>
                        <th style="width: 6%;">Đ.KT</th>
                        <th style="width: 6%;">Đ.Thi</th>
                        <th style="width: 9%;">Ký tên</th>
                        <th style="width: 5%;">Đề</th>
                        <th style="width: 5%;">Số tờ</th>
                        <th style="width: 6%;">Ghi chú</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($pageRows as $row)
                        @php
                            $student = $row['student'];
                            $submission = $row['submission'];
                            $note = '';
                        @endphp

                        <tr>
                            <td class="center">
                                {{ $student->sheet_number ?: $pageIndex * $rowsPerPage + $loop->iteration }}
                            </td>
                            <td class="center mssv">{{ $student->student_code }}</td>
                            <td class="left name-cell">{{ $student->student_name ?: '' }}</td>
                            <td class="center">{{ optional($student->date_of_birth)->format('d/m/Y') ?: '' }}</td>
                            <td class="center">{{ $student->class_group ?: '' }}</td>
                            <td class="center"></td>
                            <td class="center">
                                {{ $submission ? number_format((float) $submission->score, 1) : '' }}
                            </td>
                            <td></td>
                            <td class="center">{{ $examCode->code }}</td>
                            <td></td>
                            <td class="note">{{ $note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($currentPage === $totalPages)
                <div class="note-line">
                    <strong>Ghi chú:</strong> Những sinh viên chưa đóng học phí thì không đủ điều kiện dự thi.
                </div>

                <table class="footer-table">
                    <tr>
                        <td class="summary-cell">
                            Số SV vắng thi: {{ $absentCount }}<br>
                            Số bài thi: {{ $submittedCount }}<br>
                            Số tờ giấy thi: ......
                        </td>
                        <td class="sign-cell">CÁN BỘ COI THI 1<br><span>(Ký, ghi rõ họ tên)</span></td>
                        <td class="sign-cell">CB CHẤM THI 1<br><span>(Ký, ghi rõ họ tên)</span></td>
                        <td class="sign-cell">TRƯỞNG BỘ MÔN<br><span>(Ký, ghi rõ họ tên)</span></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td class="sign-cell sign-row2">CÁN BỘ COI THI 2<br><span>(Ký, ghi rõ họ tên)</span></td>
                        <td class="sign-cell sign-row2">CB CHẤM THI 2<br><span>(Ký, ghi rõ họ tên)</span></td>
                        <td class="sign-cell sign-row2">TRƯỞNG KHOA<br><span>(Ký, ghi rõ họ tên)</span></td>
                    </tr>
                </table>
            @endif
        </div>
    @endforeach
</body>

</html>

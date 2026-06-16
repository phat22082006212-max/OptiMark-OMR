@php
    $exam = $examGroup->exam;
@endphp

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đã có điểm thi</title>
</head>

<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.55;">
    <h2 style="margin: 0 0 12px;">Đã có điểm thi</h2>

    <p>Xin chào {{ $schoolStudent->full_name ?: $schoolStudent->student_code }},</p>

    <p>
        Điểm học phần <strong>{{ $exam?->subject_name }}</strong>
        @if ($exam?->subject_code)
            (<strong>{{ $exam->subject_code }}</strong>)
        @endif
        của nhóm thi <strong>{{ $examGroup->group_name }}</strong> đã được công bố.
    </p>

    <p>Vui lòng đăng nhập hệ thống OptiMark OMR để xem kết quả chi tiết.</p>

    <p style="margin: 20px 0;">
        <a href="{{ $resultsUrl }}"
            style="display: inline-block; padding: 10px 14px; background: #1d4ed8; color: #ffffff; text-decoration: none; border-radius: 2px; font-weight: bold;">
            Xem kết quả
        </a>
    </p>

    <p style="font-size: 12px; color: #64748b;">
        Email này chỉ thông báo kết quả đã được công bố, không hiển thị điểm.
    </p>
</body>

</html>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Tài khoản sinh viên OptiMark OMR</title>
</head>

<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.55;">
    <h2 style="margin: 0 0 12px;">Tài khoản sinh viên OptiMark OMR</h2>

    <p>Xin chào {{ $schoolStudent->full_name ?: $user->name }},</p>

    <p>Admin đã tạo tài khoản đăng nhập hệ thống OptiMark OMR cho bạn.</p>

    <table cellpadding="6" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td><strong>Họ tên</strong></td>
            <td>{{ $schoolStudent->full_name ?: $user->name }}</td>
        </tr>
        <tr>
            <td><strong>Username/MSSV</strong></td>
            <td>{{ $user->username }}</td>
        </tr>
        <tr>
            <td><strong>Email</strong></td>
            <td>{{ $user->email }}</td>
        </tr>
        <tr>
            <td><strong>Mật khẩu tạm thời</strong></td>
            <td>{{ $temporaryPassword }}</td>
        </tr>
    </table>

    <p>
        Link đăng nhập:
        <a href="{{ $loginUrl }}">{{ $loginUrl }}</a>
    </p>

    <p>Vui lòng đăng nhập và đổi mật khẩu sau khi nhận tài khoản.</p>
</body>

</html>

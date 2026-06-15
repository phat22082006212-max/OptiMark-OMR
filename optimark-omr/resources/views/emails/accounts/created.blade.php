<div style="font-family: Arial, sans-serif; background-color: #f3f4f6; padding: 40px 10px;">
    <div
        style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">

        <div style="background-color: #2563eb; padding: 24px; text-align: center;">
            <h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: bold;">Chào mừng đến với OptiMark OMR
            </h1>
        </div>

        <div style="padding: 32px;">
            <p style="color: #374151; font-size: 16px; margin-bottom: 24px;">Xin chào
                <strong>{{ $user->name }}</strong>,</p>
            <p style="color: #4b5563; font-size: 16px; margin-bottom: 24px; line-height: 1.5;">Tài khoản của bạn đã được
                quản trị viên khởi tạo thành công. Dưới đây là thông tin truy cập dành cho bạn:</p>

            <table
                style="width: 100%; border-collapse: collapse; margin-bottom: 30px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                <tr>
                    <td
                        style="padding: 16px; border-bottom: 1px solid #e2e8f0; color: #64748b; font-weight: bold; width: 35%;">
                        Email đăng nhập:</td>
                    <td style="padding: 16px; border-bottom: 1px solid #e2e8f0; color: #0f172a;">{{ $user->email }}</td>
                </tr>
                <tr>
                    <td style="padding: 16px; color: #64748b; font-weight: bold;">Mật khẩu tạm thời:</td>
                    <td style="padding: 16px; color: #dc2626; font-weight: bold; font-size: 18px;">
                        {{ $temporaryPassword }}</td>
                </tr>
            </table>

            <div style="text-align: center; margin-bottom: 32px;">
                <a href="{{ $loginUrl }}"
                    style="display: inline-block; background-color: #2563eb; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 16px; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.3);">Đăng
                    nhập hệ thống</a>
            </div>

            <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 16px; margin-bottom: 24px;">
                <p style="color: #991b1b; margin: 0; font-size: 14px; line-height: 1.5;"><strong>Lưu ý quan
                        trọng:</strong> Vui lòng đổi mật khẩu ngay sau khi đăng nhập lần đầu để đảm bảo an toàn cho tài
                    khoản của bạn.</p>
            </div>

            <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">

            <p style="color: #6b7280; font-size: 15px; margin-bottom: 4px;">Trân trọng,</p>
            <p style="color: #111827; font-size: 16px; font-weight: bold; margin: 0;">Đội ngũ OptiMark OMR</p>
        </div>
    </div>
</div>

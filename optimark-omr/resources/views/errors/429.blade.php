<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quá nhiều yêu cầu</title>
    <style>
        :root {
            color-scheme: light dark;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Inter', system-ui, -apple-system, Segoe UI, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }

        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            padding: 28px;
            text-align: center;
        }

        .badge {
            width: 56px;
            height: 56px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #e0f2fe;
            color: #0284c7;
            font-size: 26px;
            font-weight: 800;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 18px;
            font-weight: 800;
        }

        p {
            margin: 0;
            font-size: 13px;
            line-height: 1.6;
            color: #64748b;
        }

        .actions {
            margin-top: 20px;
        }

        a.btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            background: #0284c7;
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        a.btn:hover {
            background: #0369a1;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: #020617;
                color: #f1f5f9;
            }

            .card {
                background: #0f172a;
                border-color: #1e293b;
            }

            .badge {
                background: rgba(2, 132, 199, 0.15);
                color: #38bdf8;
            }

            p {
                color: #94a3b8;
            }
        }
    </style>
</head>

<body>
    <div class="card">
        <div class="badge">429</div>
        <h1>Bạn thao tác quá nhanh</h1>
        <p>
            Hệ thống nhận quá nhiều yêu cầu từ tài khoản/thiết bị của bạn trong thời gian ngắn.
            Vui lòng chờ một lát rồi thử lại.
        </p>
        <div class="actions">
            <a class="btn" href="javascript:history.back()">Quay lại</a>
        </div>
    </div>
</body>

</html>

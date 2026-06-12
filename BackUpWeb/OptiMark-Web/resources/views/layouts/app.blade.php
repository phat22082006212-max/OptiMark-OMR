<!DOCTYPE html>
<html class="light" lang="vi">

<head>

    <meta charset="utf-8" />

    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>@yield('title', 'OptiMark')</title>

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap"
        rel="stylesheet" />

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        body {
            font-family: 'Inter', sans-serif;
        }

        h1,
        h2,
        h3,
        .headline {
            font-family: 'Manrope', sans-serif;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .omr-bubble {
            width: 24px;
            height: 24px;
            border: 1.5px solid rgba(185, 206, 224, 0.6);
            /* Viền màu xanh xám nhạt */
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .omr-bubble:hover {
            transform: scale(1.1);
            border-color: #00A3CC;
            /* Hover lên màu xanh ngọc */
            color: #00A3CC;
        }

        .omr-bubble.selected {
            background-color: #00609C;
            /* Khi chọn chuyển sang xanh nước biển */
            border-color: #00609C;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
            color: white;
        }
    </style>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    fontSize: {
                        'xs': '0.65rem',
                        'sm': '0.75rem',
                        'base': '0.875rem',
                        'lg': '1rem',
                        'xl': '1.125rem',
                        '2xl': '1.25rem',
                        '3xl': '1.5rem',
                        '4xl': '1.875rem',
                    },
                    colors: {
                        /* TONE MÀU CHỦ ĐẠO: ĐẠI DƯƠNG (OCEAN) */
                        "primary": "#00609C",
                        /* Xanh Nước Biển sâu (Deep Ocean) - Sang trọng, tin cậy */
                        "primary-container": "#E1F0FF",
                        /* Xanh biển rất nhạt (Bọt biển) */
                        "on-primary": "#ffffff",
                        "secondary": "#00A3CC",
                        /* Xanh Ngọc (Aqua) - Điểm nhấn nổi bật, lấp lánh */

                        /* TONE NỀN & CHỮ: XANH NAVY ÁM (Thay vì đen xám nhàm chán) */
                        "surface": "#F4F8FB",
                        /* Nền web ám xanh biển cực nhẹ, rất mát mắt */
                        "on-surface": "#112A46",
                        /* Chữ màu Navy đậm, dễ đọc mà không bị gắt như màu đen */
                        "surface-container-lowest": "#ffffff",
                        /* Nền thẻ Card (Trắng) */
                        "surface-container-low": "#EAF1F8",
                        /* Xám ngả xanh nhạt */
                        "surface-container-high": "#D6E4F0",
                        /* Xám ngả xanh đậm hơn */
                        "outline-variant": "#B9CEE0",
                        /* Viền input */
                        "on-surface-variant": "#39526E",
                        /* Chữ phụ màu Navy xám */

                        /* TONE CẢNH BÁO (Lỗi) */
                        "error": "#E63946",
                        /* Đỏ san hô (Coral Red) - Hiện đại, không bị chói mắt */
                        "error-container": "#FFEBEC",
                        "on-error-container": "#A41623",
                    }
                }
            }
        }
    </script>
    @stack('styles')
</head>

<body class="bg-surface text-on-surface flex min-h-screen">
    @include('partials.sidebar')

    <main class="flex-1 md:ml-64 flex flex-col min-h-screen relative">
        @include('partials.header')

        <div class="p-8 flex-1" id="content-canvas">
            @yield('content')
        </div>

        @include('partials.toast')
        @include('partials.confirm')

        <div class="fixed bottom-8 right-8 z-50">
            <button
                class="w-16 h-16 bg-primary text-white rounded-3xl shadow-xl shadow-primary/40 flex items-center justify-center hover:scale-110 active:scale-95 transition-all group overflow-hidden">
                <div
                    class="absolute inset-0 bg-gradient-to-tr from-primary to-secondary opacity-0 group-hover:opacity-100 transition-opacity">
                </div>
                <span
                    class="material-symbols-outlined text-3xl relative z-10 text-white transition-colors">smart_toy</span>
            </button>
        </div>
    </main>

    @stack('scripts')
    <script>
        // --- 1. LOGIC TOAST NOTIFICATION ---
        function showToast(message, type = 'success') {
            const toast = document.getElementById('global-toast');
            const icon = document.getElementById('toast-icon');
            const msg = document.getElementById('toast-message');

            if (!toast) {
                console.error("Không tìm thấy thẻ HTML của Toast!");
                return;
            }

            // Gán nội dung
            msg.innerText = message;

            // Xóa màu cũ
            toast.classList.remove('bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-error-container',
                'border-error/30', 'text-on-error-container');
            icon.classList.remove('text-emerald-600', 'text-error');

            // Thêm màu mới
            if (type === 'success') {
                toast.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                icon.innerText = 'check_circle';
                icon.classList.add('text-emerald-600');
            } else {
                toast.classList.add('bg-error-container', 'border-error/30', 'text-on-error-container');
                icon.innerText = 'error';
                icon.classList.add('text-error');
            }

            // Hiển thị Toast (bằng cách xóa class ẩn đi)
            toast.classList.remove('translate-x-full', 'opacity-0');

            // Tự động ẩn sau 4 giây
            setTimeout(() => closeToast(), 4000);
        }

        function closeToast() {
            const toast = document.getElementById('global-toast');
            if (toast) {
                toast.classList.add('translate-x-full', 'opacity-0');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Tự động kích hoạt Toast nếu Laravel trả về session
            @if (session('success'))
                showToast({!! json_encode(session('success')) !!}, 'success');
            @endif

            @if (session('error'))
                showToast({!! json_encode(session('error')) !!}, 'error');
            @endif
        });

        // --- 2. LOGIC CONFIRM MODAL (Giữ nguyên) ---
        let formToSubmit = null;

        function openConfirmModal(message, formElement) {
            document.getElementById('confirm-message').innerText = message;
            const modal = document.getElementById('global-confirm-modal');
            const content = document.getElementById('confirm-modal-content');

            formToSubmit = formElement;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeConfirmModal() {
            const modal = document.getElementById('global-confirm-modal');
            const content = document.getElementById('confirm-modal-content');

            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                formToSubmit = null;
            }, 150);
        }

        function executeConfirmAction() {
            if (formToSubmit) {
                formToSubmit.submit();
            }
        }
    </script>
</body>

</html>

@php
    $appDisplayName = 'OptiMark OMR';
    $schoolName = 'Khoa Công nghệ thông tin';
    $maintenanceNote = '';
    $uiCompactMode = true;
    $uiAnimationsEnabled = true;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('system_settings')) {
            $appDisplayName =
                trim((string) \App\Models\SystemSetting::getValue('app_display_name', $appDisplayName)) ?:
                $appDisplayName;
            $schoolName = trim((string) \App\Models\SystemSetting::getValue('school_name', $schoolName)) ?: $schoolName;
            $maintenanceNote = trim((string) \App\Models\SystemSetting::getValue('maintenance_note', ''));
            $uiCompactMode = \App\Models\SystemSetting::boolValue('ui_compact_mode', true);
            $uiAnimationsEnabled = \App\Models\SystemSetting::boolValue('ui_enable_animations', true);
        }
    } catch (\Throwable) {
        // Fall back to defaults when settings are not available yet.
    }

    $choices = ['A', 'B', 'C', 'D'];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="dark {{ $uiCompactMode ? 'ui-compact' : 'ui-comfortable' }} {{ $uiAnimationsEnabled ? 'ui-animations-enabled' : 'ui-animations-disabled' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('page_title', 'Đăng nhập') - {{ $appDisplayName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet">

    <script>
        (() => {
            const savedTheme = localStorage.getItem('optimark-theme') || 'dark';

            if (savedTheme !== 'light') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <style>
        @keyframes optimarkScan {

            0%,
            100% {
                transform: translateY(-14vh);
                opacity: .18;
            }

            50% {
                transform: translateY(114vh);
                opacity: .9;
            }
        }

        @keyframes optimarkMobileScan {

            0%,
            100% {
                transform: translateY(-14vh);
                opacity: .16;
            }

            50% {
                transform: translateY(114vh);
                opacity: .72;
            }
        }

        .login-omr-grid {
            background-image:
                linear-gradient(to right, rgba(186, 230, 253, .075) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(186, 230, 253, .075) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .login-scan-line {
            animation: optimarkScan 4.5s ease-in-out infinite;
        }

        .login-mobile-scan-line {
            animation: optimarkMobileScan 4.4s ease-in-out infinite;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="h-dvh overflow-hidden bg-[#06152f] font-sans text-slate-100 antialiased {{ $uiCompactMode ? 'ui-compact' : 'ui-comfortable' }} {{ $uiAnimationsEnabled ? 'ui-animations-enabled' : 'ui-animations-disabled' }}"
    data-ui-animations="{{ $uiAnimationsEnabled ? '1' : '0' }}">

    <main class="relative h-dvh w-full overflow-hidden">
        {{-- Nền OMR --}}
        <div class="pointer-events-none absolute inset-0 login-omr-grid">
            {{-- Nền desktop --}}
            <div
                class="absolute inset-0 hidden bg-[radial-gradient(circle_at_16%_18%,rgba(56,189,248,.42),transparent_34%),radial-gradient(circle_at_82%_82%,rgba(125,211,252,.30),transparent_36%),linear-gradient(135deg,#071a35_0%,#0f2a4d_42%,#123c68_100%)] md:block">
            </div>

            {{-- Nền mobile --}}
            <div
                class="absolute inset-0 bg-[radial-gradient(circle_at_50%_12%,rgba(56,189,248,.34),transparent_34%),radial-gradient(circle_at_50%_86%,rgba(125,211,252,.28),transparent_34%),linear-gradient(180deg,#08213d_0%,#0c2d50_48%,#123f68_100%)] md:hidden">
            </div>

            <div
                class="absolute left-0 top-0 hidden h-full w-9 flex-col items-center justify-between border-r border-white/[0.12] py-7 md:flex">
                @for ($i = 0; $i < 30; $i++)
                    <span class="h-1 w-3 bg-sky-200/20"></span>
                @endfor
            </div>

            <div
                class="absolute right-0 top-0 hidden h-full w-9 flex-col items-center justify-between border-l border-white/[0.12] py-7 md:flex">
                @for ($i = 0; $i < 30; $i++)
                    <span class="h-1 w-3 bg-sky-200/20"></span>
                @endfor
            </div>

            {{-- Desktop OMR --}}
            <div class="absolute inset-y-0 left-10 right-10 hidden overflow-hidden md:block">
                <div class="grid h-full grid-cols-4 gap-8 p-8 opacity-[0.22]">
                    @for ($col = 0; $col < 4; $col++)
                        <div class="space-y-4">
                            @for ($row = 1; $row <= 18; $row++)
                                @php
                                    $number = str_pad((string) ($col * 18 + $row), 2, '0', STR_PAD_LEFT);
                                    $filledIndex = ($row + $col) % 4;
                                @endphp

                                <div class="flex items-center gap-3">
                                    <span class="w-6 font-mono text-[12px] font-bold text-sky-100/75">
                                        {{ $number }}
                                    </span>

                                    @foreach ($choices as $index => $choice)
                                        <span
                                            class="flex h-5 w-5 items-center justify-center rounded-full border text-[10px] font-extrabold
                                            {{ $index === $filledIndex
                                                ? 'border-cyan-200 bg-cyan-300/30 text-white shadow-[0_0_18px_rgba(103,232,249,.55)]'
                                                : 'border-sky-100/55 text-sky-100/80' }}">
                                            {{ $choice }}
                                        </span>
                                    @endforeach
                                </div>
                            @endfor
                        </div>
                    @endfor
                </div>

                <div
                    class="login-scan-line absolute left-0 top-0 h-[2px] w-full bg-cyan-200/95 shadow-[0_0_28px_rgba(103,232,249,.95)] blur-[0.5px]">
                </div>
            </div>

            {{-- Mobile OMR 2 cột toàn màn hình --}}
            <div class="absolute inset-0 overflow-hidden md:hidden">
                <div class="absolute inset-0 grid grid-cols-2 gap-5 px-7 py-8 opacity-[0.16]">
                    @for ($col = 0; $col < 2; $col++)
                        <div class="space-y-3">
                            @for ($row = 1; $row <= 24; $row++)
                                @php
                                    $number = str_pad((string) ($col * 24 + $row), 2, '0', STR_PAD_LEFT);
                                    $filledIndex = ($row + $col) % 4;
                                @endphp

                                <div class="flex items-center gap-2">
                                    <span class="w-5 font-mono text-[10px] font-bold text-sky-100/80">
                                        {{ $number }}
                                    </span>

                                    @foreach ($choices as $index => $choice)
                                        <span
                                            class="flex h-[17px] w-[17px] items-center justify-center rounded-full border text-[8px] font-extrabold
                                            {{ $index === $filledIndex
                                                ? 'border-cyan-200 bg-cyan-300/30 text-white shadow-[0_0_14px_rgba(103,232,249,.50)]'
                                                : 'border-sky-100/50 text-sky-100/75' }}">
                                            {{ $choice }}
                                        </span>
                                    @endforeach
                                </div>
                            @endfor
                        </div>
                    @endfor
                </div>

                {{-- Lớp phủ nhẹ để form vẫn dễ đọc --}}
                <div class="absolute inset-0 bg-[#06152f]/20"></div>

                {{-- Scan line mobile chạy toàn màn hình --}}
                <div
                    class="login-mobile-scan-line absolute left-0 top-0 h-[2px] w-full bg-cyan-200/90 shadow-[0_0_26px_rgba(103,232,249,.92)] blur-[0.5px]">
                </div>
            </div>
        </div>

        {{-- Nội dung --}}
        <div class="relative z-10 flex h-dvh w-full flex-col md:flex-row">
            {{-- Cột giới thiệu desktop --}}
            <section class="hidden h-full w-[55%] flex-col justify-center px-12 py-10 md:flex xl:px-24">
                <div class="max-w-xl">
                    <div class="mb-8 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-cyan-200/55 bg-cyan-300/20 text-cyan-50">
                            <span class="material-symbols-outlined text-[23px]">document_scanner</span>
                        </div>

                        <div>
                            <div class="text-[26px] font-extrabold tracking-[-0.04em] text-white">
                                {{ $appDisplayName }}
                            </div>
                            <div class="mt-0.5 text-[11px] font-semibold text-slate-200">
                                {{ $schoolName }}
                            </div>
                        </div>
                    </div>

                    <div
                        class="mb-5 inline-flex items-center gap-2 rounded-[2px] border border-cyan-200/45 bg-white/[0.10] px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-[0.16em] text-cyan-50 backdrop-blur">
                        <span class="material-symbols-outlined text-[15px]">auto_awesome</span>
                        AI Assisted OMR
                    </div>

                    <h1 class="max-w-[560px] text-[34px] font-extrabold leading-tight tracking-[-0.04em] text-white">
                        Hệ thống chấm bài trắc nghiệm bằng AI
                    </h1>

                    <p class="mt-4 max-w-[540px] text-[15px] leading-7 text-slate-200">
                        Quản lý kỳ thi, nhận dạng phiếu trả lời, chấm điểm tự động và công bố kết quả cho sinh viên.
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/[0.10] px-3 py-1.5 text-[11px] font-bold text-white backdrop-blur">
                            <span class="material-symbols-outlined text-[15px] text-cyan-200">memory</span>
                            OMR Detection
                        </span>

                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/[0.10] px-3 py-1.5 text-[11px] font-bold text-white backdrop-blur">
                            <span class="material-symbols-outlined text-[15px] text-cyan-200">speed</span>
                            Auto Grading
                        </span>

                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/[0.10] px-3 py-1.5 text-[11px] font-bold text-white backdrop-blur">
                            <span class="material-symbols-outlined text-[15px] text-cyan-200">analytics</span>
                            Result Publishing
                        </span>
                    </div>
                </div>
            </section>

            {{-- Form --}}
            <section
                class="flex h-full w-full items-center justify-center px-5 py-6 md:w-[45%] md:justify-start md:px-10 xl:px-20">
                <div class="w-full max-w-[410px]">
                    <div class="mb-7 flex items-center gap-3 md:hidden">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] border border-cyan-200/55 bg-cyan-300/20 text-cyan-50">
                            <span class="material-symbols-outlined text-[22px]">document_scanner</span>
                        </div>

                        <div class="min-w-0">
                            <div class="truncate text-[20px] font-extrabold tracking-[-0.03em] text-white">
                                {{ $appDisplayName }}
                            </div>
                            <div class="truncate text-[11px] font-semibold text-slate-200">
                                {{ $schoolName }}
                            </div>
                        </div>
                    </div>

                    @if ($maintenanceNote !== '')
                        <div
                            class="mb-4 border border-amber-300/40 bg-amber-400/15 px-3 py-2 text-[11px] font-semibold leading-5 text-amber-50 backdrop-blur">
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined mt-0.5 text-[15px]">info</span>
                                <span>{{ $maintenanceNote }}</span>
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </section>
        </div>
    </main>

    @include('layouts.partials.toast')

    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof window.showToast === 'function') {
                    showToast('Thành công', @json(session('success')), 'success');
                }
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof window.showToast === 'function') {
                    showToast('Có lỗi xảy ra', @json(session('error')), 'error');
                }
            });
        </script>
    @endif

    @if (session('warning'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof window.showToast === 'function') {
                    showToast('Cảnh báo', @json(session('warning')), 'warning');
                }
            });
        </script>
    @endif
</body>

</html>

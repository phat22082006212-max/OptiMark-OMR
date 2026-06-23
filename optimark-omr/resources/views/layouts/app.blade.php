@php
    $appDisplayName = 'OptiMark OMR';
    $schoolName = 'Khoa Công nghệ thông tin';
    $maintenanceNote = '';
    $uiCompactMode = true;
    $uiAnimationsEnabled = true;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('system_settings')) {
            $appDisplayName = trim((string) \App\Models\SystemSetting::getValue('app_display_name', $appDisplayName)) ?: $appDisplayName;
            $schoolName = trim((string) \App\Models\SystemSetting::getValue('school_name', $schoolName)) ?: $schoolName;
            $maintenanceNote = trim((string) \App\Models\SystemSetting::getValue('maintenance_note', ''));
            $uiCompactMode = \App\Models\SystemSetting::boolValue('ui_compact_mode', true);
            $uiAnimationsEnabled = \App\Models\SystemSetting::boolValue('ui_enable_animations', true);
        }
    } catch (\Throwable) {
        // Fall back to defaults when settings are not available yet.
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="{{ $uiCompactMode ? 'ui-compact' : 'ui-comfortable' }} {{ $uiAnimationsEnabled ? 'ui-animations-enabled' : 'ui-animations-disabled' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('page_title', $appDisplayName) - {{ $appDisplayName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet">

    <script>
        (() => {
            const savedTheme = localStorage.getItem('optimark-theme') || 'light';

            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 font-sans text-slate-800 dark:bg-slate-950 dark:text-slate-100 {{ $uiCompactMode ? 'ui-compact' : 'ui-comfortable' }} {{ $uiAnimationsEnabled ? 'ui-animations-enabled' : 'ui-animations-disabled' }}" data-ui-animations="{{ $uiAnimationsEnabled ? '1' : '0' }}">
    <div id="app-shell" class="min-h-screen">
        @include('layouts.partials.sidebar')

        <div id="main-panel" class="min-h-screen pl-0 transition-all duration-200 xl:pl-[16rem]">
            <div class="sticky top-0 z-40 hidden xl:block">
                @include('layouts.partials.topbar')
            </div>

            @if ($maintenanceNote !== '')
                <div class="border-b border-amber-200 bg-amber-50 px-4 py-2 text-[11px] font-semibold text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-100 md:px-5">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined mt-0.5 text-[15px]">info</span>
                        <span>{{ $maintenanceNote }}</span>
                    </div>
                </div>
            @endif

            <main class="p-4 pb-24 md:p-5 md:pb-24 xl:pb-5">
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials.toast')
    @include('layouts.partials.confirm-modal')

    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                showToast('Thành công', @json(session('success')), 'success');
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                showToast('Có lỗi xảy ra', @json(session('error')), 'error');
            });
        </script>
    @endif

    @if (session('warning'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                showToast('Cảnh báo', @json(session('warning')), 'warning');
            });
        </script>
    @endif
</body>

</html>

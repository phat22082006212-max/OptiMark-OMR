<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'OptiMark OMR') }}</title>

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

<body class="font-sans bg-slate-100 text-slate-800 dark:bg-slate-950 dark:text-slate-100">
    <div id="app-shell" class="min-h-screen">
        <div id="mobile-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 md:hidden"></div>

        @include('layouts.partials.sidebar')

        <div id="main-panel" class="min-h-screen pl-0 md:pl-[15rem] transition-all duration-200">
            @include('layouts.partials.topbar')

            <main class="p-4 md:p-5">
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

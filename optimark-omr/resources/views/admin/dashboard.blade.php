@extends('layouts.app')

@section('page_title', 'Admin Dashboard')

@section('content')
    @php
        $canManageUsers = auth()->user()?->hasPermission('user.manage') ?? false;
        $canViewLogs = auth()->user()?->hasPermission('system.log.view') ?? false;
        $canViewSchoolStudents = auth()->user()?->hasPermission('school_students.view') ?? false;
    @endphp
    @php
        $rangeLabel = match ($range ?? '30d') {
            '7d' => '7 ngày gần nhất',
            'all' => 'Toàn bộ dữ liệu',
            default => '30 ngày gần nhất',
        };

        $statusMap = [
            'graded' => [
                'label' => 'Đã chấm',
                'icon' => 'check_circle',
                'class' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
            ],
            'warning' => [
                'label' => 'Cảnh báo',
                'icon' => 'warning',
                'class' =>
                    'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
            ],
            'manual_review' => [
                'label' => 'Cần kiểm tra',
                'icon' => 'priority_high',
                'class' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
            ],
            'reviewed' => [
                'label' => 'Đã hiệu chỉnh',
                'icon' => 'edit_note',
                'class' =>
                    'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300',
            ],
        ];
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Admin Dashboard',
                'icon' => 'admin_panel_settings',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-blue-100 opacity-60 blur-2xl dark:bg-blue-900/40"></div>

                <div class="relative flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">admin_panel_settings</span>
                                Admin Dashboard
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ now()->format('d/m/Y H:i') }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-violet-200 bg-violet-50 px-2 py-1 text-[10px] font-bold text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                                {{ $rangeLabel }}
                            </span>
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Tổng quan quản trị hệ thống OMR
                        </h1>

                        <p class="mt-1 max-w-[820px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Theo dõi nhanh người dùng, kho sinh viên, học phần KH03, kỳ thi, bài chấm và nhật ký vận hành.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col gap-2 xl:items-end">
                        <div
                            class="flex w-fit flex-wrap gap-1 rounded-[2px] border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-950">
                            <a href="{{ route('admin.dashboard', ['range' => '7d']) }}"
                                class="inline-flex h-7 items-center rounded-[2px] px-2 text-[10px] font-bold transition
                                {{ ($range ?? '30d') === '7d'
                                    ? 'bg-blue-700 text-white'
                                    : 'text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-900' }}">
                                7 ngày
                            </a>

                            <a href="{{ route('admin.dashboard', ['range' => '30d']) }}"
                                class="inline-flex h-7 items-center rounded-[2px] px-2 text-[10px] font-bold transition
                                {{ ($range ?? '30d') === '30d'
                                    ? 'bg-blue-700 text-white'
                                    : 'text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-900' }}">
                                30 ngày
                            </a>

                            <a href="{{ route('admin.dashboard', ['range' => 'all']) }}"
                                class="inline-flex h-7 items-center rounded-[2px] px-2 text-[10px] font-bold transition
                                {{ ($range ?? '30d') === 'all'
                                    ? 'bg-blue-700 text-white'
                                    : 'text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-900' }}">
                                Tất cả
                            </a>
                        </div>

                        <div class="flex flex-wrap gap-2 xl:justify-end">
                            @if ($canManageUsers)
                            <a href="{{ url('/admin/users') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                                <span class="material-symbols-outlined text-[15px]">manage_accounts</span>
                                Người dùng
                            </a>
                            @endif

                            @if ($canViewLogs)
                            <a href="{{ url('/admin/logs') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[15px]">history</span>
                                Nhật ký
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Người dùng
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['total_users'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">groups</span>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2 text-[10px]">
                    <div>
                        <div class="text-slate-500 dark:text-slate-400">Admin</div>
                        <div class="font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['admin_count'] ?? 0) }}
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-500 dark:text-slate-400">GV</div>
                        <div class="font-extrabold text-blue-700 dark:text-blue-300">
                            {{ number_format($summary['teacher_count'] ?? 0) }}
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-500 dark:text-slate-400">SV</div>
                        <div class="font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format($summary['student_count'] ?? 0) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Sinh viên kho
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($summary['total_school_students'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <span class="material-symbols-outlined text-[22px]">badge</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Đã tạo tài khoản</span>
                    <span class="font-bold text-violet-700 dark:text-violet-300">
                        {{ number_format($summary['linked_student_accounts'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Học phần KH03
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-indigo-700 dark:text-indigo-300">
                            {{ number_format($summary['total_subjects'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-300">
                        <span class="material-symbols-outlined text-[22px]">menu_book</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Mã đề / đáp án</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">
                        {{ number_format($summary['total_exam_codes'] ?? 0) }}
                        /
                        {{ number_format($summary['total_answer_keys'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Kỳ thi / bài chấm
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format($summary['total_submissions'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-[22px]">fact_check</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>{{ number_format($summary['total_exams'] ?? 0) }} kỳ thi</span>
                    <span class="font-bold text-red-700 dark:text-red-300">
                        {{ number_format($summary['need_review_count'] ?? 0) }} cần kiểm tra
                    </span>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            <section class="app-card ui-reveal xl:col-span-8">
                <div class="app-card-header">
                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                    monitoring
                                </span>
                                Hoạt động chấm bài
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Tổng bài đã chấm, bài cần kiểm tra và bài đã hiệu chỉnh theo khoảng lọc.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($statusMap as $key => $item)
                                <div
                                    class="inline-flex items-center gap-1 rounded-[2px] border px-2 py-1 text-[10px] font-bold {{ $item['class'] }}">
                                    <span class="material-symbols-outlined text-[13px]">{{ $item['icon'] }}</span>
                                    {{ $item['label'] }}:
                                    {{ number_format($statusSummary[$key] ?? 0) }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="app-card-body">
                    <div class="h-[320px]">
                        <canvas id="adminActivityChart"></canvas>
                    </div>
                </div>
            </section>

            <section class="app-card ui-reveal xl:col-span-4">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-red-700 dark:text-red-300">
                            history
                        </span>
                        Log gần đây
                    </h2>
                </div>

                <div class="app-card-body">
                    @if (($recentLogs ?? collect())->count() > 0)
                        <div class="space-y-2">
                            @foreach ($recentLogs as $log)
                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div
                                                class="truncate text-[11px] font-extrabold text-slate-900 dark:text-slate-100">
                                                {{ $log->description ?: $log->action_name }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500">
                                                {{ $log->username ?: 'Hệ thống' }}
                                                @if ($log->role_name)
                                                    · {{ $log->role_name }}
                                                @endif
                                            </div>
                                        </div>

                                        <span
                                            class="shrink-0 rounded-[2px] bg-slate-100 px-1.5 py-1 text-[9px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $log->action_group }}
                                        </span>
                                    </div>

                                    <div class="mt-2 text-[9px] text-slate-500">
                                        {{ optional($log->created_at ? \Carbon\Carbon::parse($log->created_at) : null)->format('d/m H:i') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-5 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950">
                            Chưa có log hệ thống.
                        </div>
                    @endif
                </div>
            </section>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-violet-700 dark:text-violet-300">
                                dynamic_feed
                            </span>
                            Tài khoản / sinh viên / kỳ thi gần đây
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Gom các thay đổi mới nhất để Admin nắm nhanh dữ liệu phát sinh.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($canViewSchoolStudents)
                        <a href="{{ url('/admin/students') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[15px]">badge</span>
                            Kho sinh viên
                        </a>
                        @endif

                        <a href="{{ url('/admin/subjects') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[15px]">menu_book</span>
                            Học phần
                        </a>
                    </div>
                </div>
            </div>

            <div class="app-card-body">
                @if (($recentItems ?? collect())->count() > 0)
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-4">
                        @foreach ($recentItems as $item)
                            @php
                                $createdAt = !empty($item['created_at'])
                                    ? \Carbon\Carbon::parse($item['created_at'])->format('d/m H:i')
                                    : '--';
                            @endphp

                            <div
                                class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-start gap-2">
                                    <div
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] border border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                                        <span class="material-symbols-outlined text-[18px]">{{ $item['icon'] }}</span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[9px] font-bold uppercase text-blue-700 dark:text-blue-300">
                                                {{ $item['type'] }}
                                            </span>

                                            <span
                                                class="shrink-0 rounded-[2px] bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $item['badge'] }}
                                            </span>
                                        </div>

                                        <div class="mt-1 truncate text-[11px] font-extrabold text-slate-900 dark:text-slate-100"
                                            title="{{ $item['title'] }}">
                                            {{ $item['title'] }}
                                        </div>

                                        <div class="mt-0.5 truncate text-[9px] text-slate-500"
                                            title="{{ $item['meta'] }}">
                                            {{ $item['meta'] }}
                                        </div>

                                        <div class="mt-2 text-[9px] text-slate-500">
                                            {{ $createdAt }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div
                        class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-5 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950">
                        Chưa có dữ liệu gần đây.
                    </div>
                @endif
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const activityStats = @json($activityStats ?? []);

            if (typeof Chart === 'undefined') {
                console.warn('Chart.js chưa được tải. Kiểm tra resources/js/app.js hoặc Vite build.');
                return;
            }

            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#cbd5e1' : '#475569';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)';
            const activityCanvas = document.getElementById('adminActivityChart');

            if (!activityCanvas) {
                return;
            }

            const pointRadius = activityStats.length > 14 ? 2 : 4;
            const pointHoverRadius = activityStats.length > 14 ? 4 : 6;

            new Chart(activityCanvas, {
                type: 'line',
                data: {
                    labels: activityStats.map(item => item.date),
                    datasets: [{
                            label: 'Tổng bài chấm',
                            data: activityStats.map(item => Number(item.total || 0)),
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.12)',
                            fill: true,
                            tension: 0.35,
                            pointRadius,
                            pointHoverRadius,
                            borderWidth: 2,
                        },
                        {
                            label: 'Cần kiểm tra',
                            data: activityStats.map(item => Number(item.need_review || 0)),
                            borderColor: '#dc2626',
                            backgroundColor: 'rgba(220, 38, 38, 0.08)',
                            fill: true,
                            tension: 0.35,
                            pointRadius,
                            pointHoverRadius,
                            borderWidth: 2,
                        },
                        {
                            label: 'Đã hiệu chỉnh',
                            data: activityStats.map(item => Number(item.reviewed || 0)),
                            borderColor: '#7c3aed',
                            backgroundColor: 'rgba(124, 58, 237, 0.08)',
                            fill: true,
                            tension: 0.35,
                            pointRadius,
                            pointHoverRadius,
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: textColor,
                                boxWidth: 10,
                                boxHeight: 10,
                                usePointStyle: true,
                                font: {
                                    size: 10,
                                    weight: 'bold',
                                },
                            },
                        },
                        tooltip: {
                            backgroundColor: isDark ? '#020617' : '#ffffff',
                            titleColor: isDark ? '#f8fafc' : '#0f172a',
                            bodyColor: isDark ? '#cbd5e1' : '#334155',
                            borderColor: isDark ? '#334155' : '#e2e8f0',
                            borderWidth: 1,
                            padding: 10,
                            callbacks: {
                                title: function(items) {
                                    const index = items?.[0]?.dataIndex ?? 0;
                                    return activityStats[index]?.label || activityStats[index]?.date ||
                                        '';
                                },
                                label: function(context) {
                                    return `${context.dataset.label}: ${context.raw} bài`;
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: textColor,
                                autoSkip: true,
                                maxTicksLimit: activityStats.length > 14 ? 8 : 7,
                                maxRotation: 0,
                                minRotation: 0,
                                font: {
                                    size: activityStats.length > 14 ? 9 : 10,
                                    weight: 'bold',
                                },
                            },
                            grid: {
                                display: false,
                            },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: textColor,
                                precision: 0,
                                font: {
                                    size: 10,
                                },
                            },
                            grid: {
                                color: gridColor,
                            },
                        },
                    },
                },
            });
        });
    </script>
@endsection

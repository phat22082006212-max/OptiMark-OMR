@extends('layouts.app')

@section('page_title', 'Admin Dashboard')

@section('content')
    @php
        $statusMap = [
            'graded' => [
                'label' => 'Đã chấm',
                'class' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                'icon' => 'check_circle',
            ],
            'warning' => [
                'label' => 'Cảnh báo',
                'class' =>
                    'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                'icon' => 'warning',
            ],
            'manual_review' => [
                'label' => 'Cần kiểm tra',
                'class' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                'icon' => 'priority_high',
            ],
            'reviewed' => [
                'label' => 'Đã hiệu chỉnh',
                'class' =>
                    'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300',
                'icon' => 'edit_note',
            ],
        ];

        $rangeLabel = match ($range ?? '30d') {
            '7d' => '7 ngày gần nhất',
            'all' => 'Toàn bộ dữ liệu',
            default => '30 ngày gần nhất',
        };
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
                            Theo dõi người dùng, giảng viên, kỳ thi, dữ liệu import, bài chấm, cảnh báo và hoạt động hiệu
                            chỉnh
                            trên toàn hệ thống.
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
                            <a href="{{ url('/admin/users') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                                <span class="material-symbols-outlined text-[15px]">manage_accounts</span>
                                Người dùng
                            </a>

                            <a href="{{ url('/admin/logs') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[15px]">history</span>
                                Nhật ký
                            </a>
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

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Đang hoạt động</span>
                    <span class="font-bold text-emerald-700 dark:text-emerald-300">
                        {{ number_format($summary['active_users'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Giảng viên
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-blue-700 dark:text-blue-300">
                            {{ number_format($summary['teacher_count'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-300">
                        <span class="material-symbols-outlined text-[22px]">school</span>
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Tài khoản có vai trò giảng viên.
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Kỳ thi
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($summary['total_exams'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <span class="material-symbols-outlined text-[22px]">description</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Mã đề</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">
                        {{ number_format($summary['total_exam_codes'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Bài đã chấm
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
                    <span>Cần kiểm tra</span>
                    <span class="font-bold text-red-700 dark:text-red-300">
                        {{ number_format($summary['need_review_count'] ?? 0) }}
                    </span>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 xl:grid-cols-4">
            <div
                class="rounded-[2px] border border-blue-200 bg-blue-50 p-4 dark:border-blue-900 dark:bg-blue-950/40 ui-reveal">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-blue-700 dark:text-blue-300">
                            Điểm trung bình
                        </div>
                        <div class="mt-2 text-[24px] font-extrabold text-blue-700 dark:text-blue-300">
                            {{ number_format((float) ($summary['average_score'] ?? 0), 2) }}
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-[26px] text-blue-700 dark:text-blue-300">analytics</span>
                </div>
            </div>

            <div
                class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950/40 ui-reveal">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                            Điểm cao nhất
                        </div>
                        <div class="mt-2 text-[24px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format((float) ($summary['max_score'] ?? 0), 2) }}
                        </div>
                    </div>
                    <span
                        class="material-symbols-outlined text-[26px] text-emerald-700 dark:text-emerald-300">trending_up</span>
                </div>
            </div>

            <div
                class="rounded-[2px] border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40 ui-reveal">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">
                            Tỉ lệ cảnh báo
                        </div>
                        <div class="mt-2 text-[24px] font-extrabold text-amber-700 dark:text-amber-300">
                            {{ number_format((float) ($summary['warning_rate'] ?? 0), 1) }}%
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-[26px] text-amber-700 dark:text-amber-300">warning</span>
                </div>
            </div>

            <div
                class="rounded-[2px] border border-violet-200 bg-violet-50 p-4 dark:border-violet-900 dark:bg-violet-950/40 ui-reveal">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-violet-700 dark:text-violet-300">
                            DS sinh viên import
                        </div>
                        <div class="mt-2 text-[24px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($summary['total_imported_students'] ?? 0) }}
                        </div>
                    </div>
                    <span
                        class="material-symbols-outlined text-[26px] text-violet-700 dark:text-violet-300">upload_file</span>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            <div class="space-y-4 xl:col-span-8">
                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h2
                                    class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                    <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                        monitoring
                                    </span>
                                    Hoạt động chấm bài
                                </h2>
                                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    Biểu đồ tổng số bài chấm, bài cần kiểm tra và bài đã hiệu chỉnh trong 30 ngày gần nhất.
                                </p>
                            </div>

                            <span
                                class="w-fit rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ ($range ?? '30d') === '7d' ? 'Biểu đồ 7 ngày' : 'Biểu đồ 30 ngày' }}
                            </span>
                        </div>
                    </div>

                    <div class="app-card-body">
                        <div class="h-[320px]">
                            <canvas id="adminDailyChart"></canvas>
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-indigo-700 dark:text-indigo-300">
                                workspace_premium
                            </span>
                            Hiệu suất giảng viên
                        </h2>
                    </div>

                    <div class="app-card-body overflow-hidden">
                        @if (($teacherPerformance ?? collect())->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[760px] table-fixed text-left text-[10px]">
                                    <colgroup>
                                        <col class="w-[25%]">
                                        <col class="w-[13%]">
                                        <col class="w-[13%]">
                                        <col class="w-[13%]">
                                        <col class="w-[13%]">
                                        <col class="w-[13%]">
                                        <col class="w-[10%]">
                                    </colgroup>

                                    <thead
                                        class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                        <tr>
                                            <th class="px-2 py-2">Giảng viên</th>
                                            <th class="px-2 py-2">Kỳ thi</th>
                                            <th class="px-2 py-2">Bài chấm</th>
                                            <th class="px-2 py-2">Cần kiểm tra</th>
                                            <th class="px-2 py-2">TB điểm</th>
                                            <th class="px-2 py-2">Cảnh báo</th>
                                            <th class="px-2 py-2">Trạng thái</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach ($teacherPerformance as $teacher)
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                                <td class="px-2 py-2">
                                                    <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                        title="{{ $teacher['name'] }}">
                                                        {{ $teacher['name'] }}
                                                    </div>
                                                    <div class="mt-0.5 truncate text-[9px] text-slate-500"
                                                        title="{{ $teacher['email'] }}">
                                                        {{ $teacher['email'] }}
                                                    </div>
                                                </td>

                                                <td class="px-2 py-2 font-bold">
                                                    {{ number_format($teacher['exam_count']) }}
                                                </td>

                                                <td class="px-2 py-2 font-bold text-blue-700 dark:text-blue-300">
                                                    {{ number_format($teacher['submission_count']) }}
                                                </td>

                                                <td class="px-2 py-2 font-bold text-red-700 dark:text-red-300">
                                                    {{ number_format($teacher['need_review_count']) }}
                                                </td>

                                                <td class="px-2 py-2 font-bold text-emerald-700 dark:text-emerald-300">
                                                    {{ number_format((float) $teacher['average_score'], 2) }}
                                                </td>

                                                <td class="px-2 py-2">
                                                    {{ number_format((float) $teacher['warning_rate'], 1) }}%
                                                </td>

                                                <td class="px-2 py-2">
                                                    <span
                                                        class="inline-flex rounded-[2px] border px-1.5 py-1 text-[9px] font-bold
                                                        {{ $teacher['status'] === 'active'
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : 'border-red-200 bg-red-50 text-red-700' }}">
                                                        {{ $teacher['status'] === 'active' ? 'Hoạt động' : 'Khóa' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div
                                class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950">
                                Chưa có tài khoản giảng viên.
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="space-y-4 xl:col-span-4">
                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                donut_large
                            </span>
                            Trạng thái bài chấm
                        </h2>
                    </div>

                    <div class="app-card-body">
                        <div class="h-[260px]">
                            <canvas id="adminStatusChart"></canvas>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            @foreach ($statusMap as $key => $item)
                                <div class="rounded-[2px] border px-2 py-2 text-[10px] font-bold {{ $item['class'] }}">
                                    <div class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]">{{ $item['icon'] }}</span>
                                        {{ $item['label'] }}
                                    </div>
                                    <div class="mt-1 text-[16px] font-extrabold">
                                        {{ number_format($statusSummary[$key] ?? 0) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-violet-700 dark:text-violet-300">
                                manage_accounts
                            </span>
                            Cơ cấu vai trò
                        </h2>
                    </div>

                    <div class="app-card-body">
                        <div class="h-[220px]">
                            <canvas id="adminRoleChart"></canvas>
                        </div>

                        <div class="mt-3 space-y-2">
                            @foreach ($roleSummary as $role)
                                <div
                                    class="flex items-center justify-between rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-2 text-[10px] dark:border-slate-800 dark:bg-slate-950">
                                    <span class="font-bold text-slate-700 dark:text-slate-200">
                                        {{ $role->display_name }}
                                    </span>
                                    <span class="font-mono font-extrabold text-blue-700 dark:text-blue-300">
                                        {{ number_format($role->user_count) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                            description
                        </span>
                        Kỳ thi mới
                    </h2>
                </div>

                <div class="app-card-body">
                    @if (($recentExams ?? collect())->count() > 0)
                        <div class="space-y-2">
                            @foreach ($recentExams as $exam)
                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div
                                                class="truncate text-[11px] font-extrabold text-slate-900 dark:text-slate-100">
                                                {{ $exam->subject_code }} - {{ $exam->subject_name }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500">
                                                {{ $exam->teacher_name ?: 'Chưa có GV' }}
                                            </div>
                                        </div>

                                        <span
                                            class="shrink-0 rounded-[2px] bg-slate-100 px-1.5 py-1 text-[9px] font-bold dark:bg-slate-800">
                                            {{ $exam->status }}
                                        </span>
                                    </div>

                                    <div class="mt-2 text-[9px] text-slate-500">
                                        Tạo lúc
                                        {{ optional($exam->created_at ? \Carbon\Carbon::parse($exam->created_at) : null)->format('d/m H:i') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950">
                            Chưa có kỳ thi.
                        </div>
                    @endif
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                            batch_prediction
                        </span>
                        Đợt chấm gần đây
                    </h2>
                </div>

                <div class="app-card-body">
                    @if (($recentBatches ?? collect())->count() > 0)
                        <div class="space-y-2">
                            @foreach ($recentBatches as $batch)
                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="truncate text-[11px] font-extrabold text-slate-900 dark:text-slate-100">
                                        {{ $batch->title ?: 'Đợt chấm #' . $batch->id }}
                                    </div>

                                    <div class="mt-0.5 truncate text-[9px] text-slate-500">
                                        {{ $batch->teacher_name ?: 'Không rõ GV' }} · {{ $batch->subject_code ?: '--' }}
                                        @if ($batch->exam_code)
                                            · Mã {{ $batch->exam_code }}
                                        @endif
                                    </div>

                                    <div class="mt-2 text-[9px] text-slate-500">
                                        {{ number_format((int) $batch->processed_files) }}/{{ number_format((int) $batch->total_files) }}
                                        ảnh ·
                                        OK {{ number_format((int) $batch->success_files) }} ·
                                        Cảnh báo {{ number_format((int) $batch->warning_files) }} ·
                                        Lỗi {{ number_format((int) $batch->error_files) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950">
                            Chưa có đợt chấm.
                        </div>
                    @endif
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-violet-700 dark:text-violet-300">
                            edit_note
                        </span>
                        Hiệu chỉnh gần đây
                    </h2>
                </div>

                <div class="app-card-body">
                    @if (($recentReviews ?? collect())->count() > 0)
                        <div class="space-y-2">
                            @foreach ($recentReviews as $log)
                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="flex items-center justify-between gap-2">
                                        <div
                                            class="truncate font-mono text-[11px] font-extrabold text-slate-900 dark:text-slate-100">
                                            {{ $log->student_code ?: '--' }}
                                        </div>

                                        <span class="shrink-0 text-[10px] font-bold text-blue-700 dark:text-blue-300">
                                            {{ number_format((float) $log->score, 2) }}
                                        </span>
                                    </div>

                                    <div class="mt-0.5 truncate text-[9px] text-slate-500">
                                        {{ $log->reviewer_name ?: 'Không rõ người sửa' }} ·
                                        {{ $log->subject_code ?: '--' }}
                                    </div>

                                    <div class="mt-1 line-clamp-2 text-[9px] leading-4 text-slate-500">
                                        {{ $log->note ?: 'Không có ghi chú.' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950">
                            Chưa có log hiệu chỉnh.
                        </div>
                    @endif
                </div>
            </section>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[17px] text-red-700 dark:text-red-300">
                        health_and_safety
                    </span>
                    Kiểm tra sức khỏe dữ liệu
                </h2>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Các chỉ số giúp Admin phát hiện dữ liệu cần theo dõi.
                </p>
            </div>

            <div class="app-card-body">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                    <div
                        class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950/40">
                        <div class="text-[9px] font-bold uppercase text-amber-700 dark:text-amber-300">
                            MSSV UNKNOWN
                        </div>
                        <div class="mt-1 text-[20px] font-extrabold text-amber-700 dark:text-amber-300">
                            {{ number_format($systemHealth['unknown_submissions'] ?? 0) }}
                        </div>
                    </div>

                    <div class="rounded-[2px] border border-red-200 bg-red-50 p-3 dark:border-red-900 dark:bg-red-950/40">
                        <div class="text-[9px] font-bold uppercase text-red-700 dark:text-red-300">
                            Tồn đọng kiểm tra
                        </div>
                        <div class="mt-1 text-[20px] font-extrabold text-red-700 dark:text-red-300">
                            {{ number_format($systemHealth['review_backlog'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-blue-200 bg-blue-50 p-3 dark:border-blue-900 dark:bg-blue-950/40">
                        <div class="text-[9px] font-bold uppercase text-blue-700 dark:text-blue-300">
                            Mã đề thiếu đáp án
                        </div>
                        <div class="mt-1 text-[20px] font-extrabold text-blue-700 dark:text-blue-300">
                            {{ number_format($systemHealth['empty_answer_key_exam_codes'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-violet-200 bg-violet-50 p-3 dark:border-violet-900 dark:bg-violet-950/40">
                        <div class="text-[9px] font-bold uppercase text-violet-700 dark:text-violet-300">
                            Mã đề thiếu DS
                        </div>
                        <div class="mt-1 text-[20px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($systemHealth['empty_roster_exam_codes'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[9px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Job lỗi
                        </div>
                        <div class="mt-1 text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($systemHealth['failed_jobs'] ?? 0) }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dailyStats = @json($dailyStats ?? []);
            const statusSummary = @json($statusSummary ?? []);
            const roleSummary = @json($roleSummary ?? []);

            if (typeof Chart === 'undefined') {
                console.warn('Chart.js chưa được tải. Kiểm tra resources/js/app.js hoặc Vite build.');
                return;
            }

            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#cbd5e1' : '#475569';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)';

            const dailyCanvas = document.getElementById('adminDailyChart');

            if (dailyCanvas) {
                const pointRadius = dailyStats.length > 14 ? 2 : 4;
                const pointHoverRadius = dailyStats.length > 14 ? 4 : 6;

                new Chart(dailyCanvas, {
                    type: 'line',
                    data: {
                        labels: dailyStats.map(item => item.date),
                        datasets: [{
                                label: 'Tổng bài chấm',
                                data: dailyStats.map(item => Number(item.total || 0)),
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
                                data: dailyStats.map(item => Number(item.need_review || 0)),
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
                                data: dailyStats.map(item => Number(item.reviewed || 0)),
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
                                        return dailyStats[index]?.label || dailyStats[index]?.date ||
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
                                    maxTicksLimit: dailyStats.length > 14 ? 8 : 7,
                                    maxRotation: 0,
                                    minRotation: 0,
                                    font: {
                                        size: dailyStats.length > 14 ? 9 : 10,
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
            }

            const statusCanvas = document.getElementById('adminStatusChart');

            if (statusCanvas) {
                const statusData = [
                    Number(statusSummary.graded || 0),
                    Number(statusSummary.warning || 0),
                    Number(statusSummary.manual_review || 0),
                    Number(statusSummary.reviewed || 0),
                ];

                const statusTotal = statusData.reduce((sum, value) => sum + value, 0);

                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Đã chấm', 'Cảnh báo', 'Cần kiểm tra', 'Đã hiệu chỉnh'],
                        datasets: [{
                            data: statusTotal > 0 ? statusData : [1],
                            backgroundColor: statusTotal > 0 ?
                                ['#059669', '#d97706', '#dc2626', '#7c3aed'] :
                                ['#cbd5e1'],
                            borderColor: isDark ? '#020617' : '#ffffff',
                            borderWidth: 3,
                            hoverOffset: 6,
                        }, ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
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
                                    filter: function() {
                                        return statusTotal > 0;
                                    },
                                },
                            },
                            tooltip: {
                                enabled: statusTotal > 0,
                                backgroundColor: isDark ? '#020617' : '#ffffff',
                                titleColor: isDark ? '#f8fafc' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? '#334155' : '#e2e8f0',
                                borderWidth: 1,
                                padding: 10,
                            },
                        },
                    },
                });
            }

            const roleCanvas = document.getElementById('adminRoleChart');

            if (roleCanvas) {
                const roleData = roleSummary.map(item => Number(item.user_count || 0));
                const roleTotal = roleData.reduce((sum, value) => sum + value, 0);

                new Chart(roleCanvas, {
                    type: 'bar',
                    data: {
                        labels: roleSummary.map(item => item.display_name),
                        datasets: [{
                            label: 'Người dùng',
                            data: roleData,
                            backgroundColor: ['#2563eb', '#059669', '#7c3aed'],
                            borderRadius: 3,
                            barThickness: 28,
                        }, ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false,
                            },
                            tooltip: {
                                enabled: roleTotal > 0,
                                backgroundColor: isDark ? '#020617' : '#ffffff',
                                titleColor: isDark ? '#f8fafc' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? '#334155' : '#e2e8f0',
                                borderWidth: 1,
                                padding: 10,
                            },
                        },
                        scales: {
                            x: {
                                ticks: {
                                    color: textColor,
                                    font: {
                                        size: 10,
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
            }
        });
    </script>
@endsection

@extends('layouts.app')

@section('page_title', 'Nhật ký hệ thống')

@section('content')
    @php
        $groupLabels = [
            'user' => 'Người dùng',
            'auth' => 'Đăng nhập',
            'security' => 'Bảo mật',
            'exam' => 'Kỳ thi',
            'import' => 'Import',
            'grading' => 'Chấm bài',
            'result' => 'Kết quả',
            'system' => 'Hệ thống',
        ];

        $groupClasses = [
            'user' =>
                'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300',
            'auth' =>
                'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
            'security' =>
                'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
            'exam' =>
                'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300',
            'import' =>
                'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
            'grading' =>
                'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-300',
            'result' =>
                'border-cyan-200 bg-cyan-50 text-cyan-700 dark:border-cyan-900 dark:bg-cyan-950/40 dark:text-cyan-300',
            'system' =>
                'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
        ];

        $hasFilter =
            request()->filled('action_group') ||
            request()->filled('keyword') ||
            request()->filled('date_from') ||
            request()->filled('date_to');
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Admin Dashboard',
                'url' => route('admin.dashboard'),
                'icon' => 'admin_panel_settings',
            ],
            [
                'label' => 'Nhật ký hệ thống',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-violet-100 opacity-60 blur-2xl dark:bg-violet-900/40"></div>

                <div class="relative flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-violet-200 bg-violet-50 px-2 py-1 text-[10px] font-bold text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                                <span class="material-symbols-outlined text-[14px]">history</span>
                                System Logs
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['total_logs'] ?? 0) }} dòng log
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Nhật ký hoạt động hệ thống
                        </h1>

                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Theo dõi các thao tác quan trọng của Admin và người dùng: tạo tài khoản, khóa/mở khóa,
                            reset mật khẩu, import dữ liệu, chấm bài và hiệu chỉnh kết quả.
                        </p>
                    </div>

                    <a href="{{ route('admin.dashboard') }}"
                        class="inline-flex h-8 shrink-0 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[15px]">dashboard</span>
                        Dashboard
                    </a>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="app-card p-4 ui-reveal">
                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    Tổng log
                </div>
                <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                    {{ number_format($summary['total_logs'] ?? 0) }}
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:text-blue-300">
                    Hôm nay
                </div>
                <div class="mt-2 text-[26px] font-extrabold text-blue-700 dark:text-blue-300">
                    {{ number_format($summary['today_logs'] ?? 0) }}
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                    Người dùng
                </div>
                <div class="mt-2 text-[26px] font-extrabold text-emerald-700 dark:text-emerald-300">
                    {{ number_format($summary['user_logs'] ?? 0) }}
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="text-[10px] font-bold uppercase tracking-wide text-red-700 dark:text-red-300">
                    Bảo mật
                </div>
                <div class="mt-2 text-[26px] font-extrabold text-red-700 dark:text-red-300">
                    {{ number_format($summary['security_logs'] ?? 0) }}
                </div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('admin.logs.index') }}"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-violet-700 dark:text-violet-300">
                                manage_search
                            </span>
                            Tra cứu nhật ký
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo nhóm thao tác, từ khóa hoặc khoảng ngày.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-5 xl:max-w-[920px]">
                        <select name="action_group"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                            <option value="">Tất cả nhóm</option>
                            @foreach ($actionGroups as $group)
                                <option value="{{ $group }}" @selected(request('action_group') === $group)>
                                    {{ $groupLabels[$group] ?? $group }}
                                </option>
                            @endforeach
                        </select>

                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">

                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="Tên, IP, mô tả..."
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">

                        <div class="grid grid-cols-2 gap-2">
                            <button type="submit"
                                class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-2 text-[10px] font-semibold text-white hover:bg-blue-800">
                                <span class="material-symbols-outlined text-[14px]">search</span>
                                Lọc
                            </button>

                            <a href="{{ route('admin.logs.index') }}"
                                class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                Xóa
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="app-card-body overflow-hidden">
                @if ($logs->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[980px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[13%]">
                                <col class="w-[16%]">
                                <col class="w-[14%]">
                                <col class="w-[15%]">
                                <col class="w-[28%]">
                                <col class="w-[14%]">
                            </colgroup>

                            <thead
                                class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">Thời gian</th>
                                    <th class="px-2 py-2">Người thao tác</th>
                                    <th class="px-2 py-2">Nhóm</th>
                                    <th class="px-2 py-2">Hành động</th>
                                    <th class="px-2 py-2">Mô tả</th>
                                    <th class="px-2 py-2">IP</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($logs as $log)
                                    @php
                                        $groupClass = $groupClasses[$log->action_group] ?? $groupClasses['system'];
                                    @endphp

                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top text-slate-500 dark:text-slate-400">
                                            <div class="font-bold text-slate-700 dark:text-slate-200">
                                                {{ optional($log->created_at)->format('d/m/Y') }}
                                            </div>
                                            <div class="mt-0.5 text-[9px]">
                                                {{ optional($log->created_at)->format('H:i:s') }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $log->username }}">
                                                {{ $log->username ?: 'Hệ thống' }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500">
                                                {{ $log->role_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-[2px] border px-2 py-1 text-[9px] font-bold {{ $groupClass }}">
                                                {{ $groupLabels[$log->action_group] ?? $log->action_group }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono font-bold text-slate-700 dark:text-slate-200"
                                                title="{{ $log->action_name }}">
                                                {{ $log->action_name }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500">
                                                {{ class_basename($log->entity_type ?: '') ?: '--' }}
                                                #{{ $log->entity_id ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="line-clamp-2 text-[10px] leading-4 text-slate-600 dark:text-slate-300"
                                                title="{{ $log->description }}">
                                                {{ $log->description ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono text-[9px] text-slate-500"
                                                title="{{ $log->ip_address }}">
                                                {{ $log->ip_address ?: '--' }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[8px] text-slate-400"
                                                title="{{ $log->method }}">
                                                {{ $log->method ?: '--' }}
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $logs->links() }}
                    </div>
                @else
                    <div
                        class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <span class="material-symbols-outlined text-[24px]">history</span>
                        </div>

                        <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            Chưa có nhật ký phù hợp
                        </div>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Hãy thay đổi bộ lọc hoặc chờ hệ thống phát sinh thao tác mới.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection

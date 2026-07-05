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
            'setting' => 'Cấu hình',
            'permission' => 'Phân quyền',
            'answer_key' => 'Đáp án',
            'submission' => 'Bài chấm',
        ];

        $groupClasses = [
            'user' =>
                'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300',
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
            'setting' =>
                'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
            'permission' =>
                'border-fuchsia-200 bg-fuchsia-50 text-fuchsia-700 dark:border-fuchsia-900 dark:bg-fuchsia-950/40 dark:text-fuchsia-300',
            'answer_key' =>
                'border-lime-200 bg-lime-50 text-lime-700 dark:border-lime-900 dark:bg-lime-950/40 dark:text-lime-300',
            'submission' =>
                'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900 dark:bg-orange-950/40 dark:text-orange-300',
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
                                class="inline-flex items-center gap-1 rounded-lg border border-violet-200 bg-violet-50 px-2 py-1 text-[10px] font-bold text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                                <x-icon name="history" class="text-[14px]" />
                                System Logs
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['total_logs'] ?? 0) }} dòng log
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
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
                        class="inline-flex h-8 shrink-0 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <x-icon name="dashboard" class="text-[15px]" />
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
                <div class="text-[10px] font-bold uppercase tracking-wide text-sky-700 dark:text-sky-300">
                    Hôm nay
                </div>
                <div class="mt-2 text-[26px] font-extrabold text-sky-700 dark:text-sky-300">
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
                <form method="GET" action="{{ route('admin.logs.index') }}" data-auto-filter="logs-filter"
                    data-results-target="#logs-results"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="manage_search" class="text-[17px] text-violet-700 dark:text-violet-300" />
                            Tra cứu nhật ký
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo nhóm thao tác, từ khóa hoặc khoảng ngày.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-5 xl:max-w-[920px]">
                        <select name="action_group"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                            <option value="">Tất cả nhóm</option>
                            @foreach ($actionGroups as $group)
                                <option value="{{ $group }}" @selected(request('action_group') === $group)>
                                    {{ $groupLabels[$group] ?? $group }}
                                </option>
                            @endforeach
                        </select>

                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">

                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="Tên, IP, mô tả..."
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">

                        <a href="{{ route('admin.logs.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="close" class="text-[14px]" />
                            Xóa lọc
                        </a>
                    </div>
                </form>
            </div>

            <div id="logs-results" class="app-card-body overflow-hidden">
                @if ($logs->count() > 0)
                    <div class="hidden max-h-[70vh] overflow-auto rounded-lg border border-slate-100 md:block dark:border-slate-800">
                        <table class="w-full min-w-[960px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="hidden w-[12%] md:table-column">
                                <col class="w-[28%] md:w-[15%]">
                                <col class="hidden w-[12%] md:table-column">
                                <col class="w-[28%] md:w-[15%]">
                                <col class="w-[28%] md:w-[27%]">
                                <col class="hidden w-[10%] md:table-column">
                                <col class="w-[16%] md:w-[9%]">
                            </colgroup>

                            <thead
                                class="sticky top-0 z-10 bg-slate-50 text-[9px] uppercase text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)] dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="col-secondary px-2 py-2">Thời gian</th>
                                    <th class="px-2 py-2">Người thao tác</th>
                                    <th class="col-secondary px-2 py-2">Nhóm</th>
                                    <th class="px-2 py-2">Hành động</th>
                                    <th class="px-2 py-2">Mô tả</th>
                                    <th class="col-secondary px-2 py-2">IP</th>
                                    <th class="px-2 py-2 text-right">Chi tiết</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($logs as $log)
                                    @php
                                        $groupClass = $groupClasses[$log->action_group] ?? $groupClasses['system'];
                                        $detailId = 'log-detail-' . $log->id;
                                    @endphp

                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="col-secondary px-2 py-2 align-top text-slate-500 dark:text-slate-400">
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

                                        <td class="col-secondary px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-lg border px-2 py-1 text-[9px] font-bold {{ $groupClass }}">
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

                                        <td class="col-secondary px-2 py-2 align-top">
                                            <div class="truncate font-mono text-[9px] text-slate-500"
                                                title="{{ $log->ip_address }}">
                                                {{ $log->ip_address ?: '--' }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[8px] text-slate-400"
                                                title="{{ $log->method }}">
                                                {{ $log->method ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 text-right align-top">
                                            <button type="button" data-log-toggle="{{ $detailId }}"
                                                class="inline-flex h-7 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[9px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                                <x-icon name="visibility" class="text-[13px]" />
                                                Xem
                                            </button>
                                        </td>
                                    </tr>

                                    <tr id="{{ $detailId }}" class="hidden bg-slate-50/80 dark:bg-slate-950/80">
                                        <td colspan="7" class="px-3 py-3">
                                            <div class="grid gap-3 lg:grid-cols-2">
                                                <div
                                                    class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                                    <div class="mb-2 flex items-center justify-between">
                                                        <div
                                                            class="text-[10px] font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                                            Dữ liệu cũ
                                                        </div>
                                                        <span
                                                            class="rounded-lg bg-slate-100 px-1.5 py-0.5 text-[8px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                                                            old_values
                                                        </span>
                                                    </div>

                                                    <pre class="max-h-[260px] overflow-auto rounded-lg bg-slate-950 p-3 text-[10px] leading-5 text-slate-100">{{ $log->oldValuesForDisplay() }}</pre>
                                                </div>

                                                <div
                                                    class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                                    <div class="mb-2 flex items-center justify-between">
                                                        <div
                                                            class="text-[10px] font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                                            Dữ liệu mới
                                                        </div>
                                                        <span
                                                            class="rounded-lg bg-slate-100 px-1.5 py-0.5 text-[8px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                                                            new_values
                                                        </span>
                                                    </div>

                                                    <pre class="max-h-[260px] overflow-auto rounded-lg bg-slate-950 p-3 text-[10px] leading-5 text-slate-100">{{ $log->newValuesForDisplay() }}</pre>
                                                </div>
                                            </div>

                                            <div class="mt-3 grid gap-3 lg:grid-cols-3">
                                                <div
                                                    class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                                    <div
                                                        class="text-[9px] font-extrabold uppercase tracking-wide text-slate-400">
                                                        URL</div>
                                                    <div
                                                        class="mt-1 break-all font-mono text-[10px] text-slate-600 dark:text-slate-300">
                                                        {{ $log->urlForDisplay() }}
                                                    </div>
                                                </div>

                                                <div
                                                    class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                                    <div
                                                        class="text-[9px] font-extrabold uppercase tracking-wide text-slate-400">
                                                        User Agent</div>
                                                    <div class="mt-1 line-clamp-3 text-[10px] text-slate-600 dark:text-slate-300"
                                                        title="{{ $log->userAgentForDisplay() }}">
                                                        {{ $log->userAgentForDisplay() }}
                                                    </div>
                                                </div>

                                                <div
                                                    class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                                    <div
                                                        class="text-[9px] font-extrabold uppercase tracking-wide text-slate-400">
                                                        Đối tượng</div>
                                                    <div
                                                        class="mt-1 font-mono text-[10px] text-slate-600 dark:text-slate-300">
                                                        {{ $log->entity_type ?: '--' }} #{{ $log->entity_id ?: '--' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-2 md:hidden">
                        @foreach ($logs as $log)
                            @php
                                $groupClass = $groupClasses[$log->action_group] ?? $groupClasses['system'];
                                $detailId = 'log-detail-' . $log->id . '-m';
                            @endphp

                            <div
                                class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="truncate text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                            {{ $log->username ?: 'Hệ thống' }}
                                        </div>
                                        <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                            {{ $log->role_name ?: '--' }} · {{ optional($log->created_at)->format('d/m/Y H:i') }}
                                        </div>
                                    </div>

                                    <span
                                        class="inline-flex shrink-0 rounded-lg border px-2 py-1 text-[10px] font-bold {{ $groupClass }}">
                                        {{ $groupLabels[$log->action_group] ?? $log->action_group }}
                                    </span>
                                </div>

                                <div class="mt-2 font-mono text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                    {{ $log->action_name }}
                                </div>
                                <div class="mt-1 line-clamp-2 text-[11px] leading-4 text-slate-600 dark:text-slate-300">
                                    {{ $log->description ?: '--' }}
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                    <span class="truncate font-mono text-[10px] text-slate-400">
                                        {{ $log->ip_address ?: '--' }}
                                    </span>

                                    <button type="button" data-log-toggle="{{ $detailId }}"
                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-[10px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                        <x-icon name="visibility" class="text-[14px]" />
                                        Xem
                                    </button>
                                </div>

                                <div id="{{ $detailId }}" class="mt-2.5 hidden space-y-2">
                                    <div>
                                        <div class="mb-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400">
                                            Dữ liệu cũ
                                        </div>
                                        <pre class="max-h-[200px] overflow-auto rounded-lg bg-slate-950 p-2.5 text-[10px] leading-5 text-slate-100">{{ $log->oldValuesForDisplay() }}</pre>
                                    </div>
                                    <div>
                                        <div class="mb-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400">
                                            Dữ liệu mới
                                        </div>
                                        <pre class="max-h-[200px] overflow-auto rounded-lg bg-slate-950 p-2.5 text-[10px] leading-5 text-slate-100">{{ $log->newValuesForDisplay() }}</pre>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-[10px] text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                        <div class="break-all"><b class="text-slate-400">URL:</b> {{ $log->urlForDisplay() }}</div>
                                        <div class="mt-1"><b class="text-slate-400">Đối tượng:</b>
                                            {{ $log->entity_type ?: '--' }} #{{ $log->entity_id ?: '--' }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3">
                        {{ $logs->links() }}
                    </div>
                @else
                    <div
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <x-icon name="history" class="text-[24px]" />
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
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('click', function(event) {
                const button = event.target.closest('[data-log-toggle]');

                if (!button) {
                    return;
                }

                const targetId = button.getAttribute('data-log-toggle');
                const row = document.getElementById(targetId);

                if (!row) {
                    return;
                }

                row.classList.toggle('hidden');

                const isOpen = !row.classList.contains('hidden');
                button.classList.toggle('bg-sky-50', isOpen);
                button.classList.toggle('text-sky-700', isOpen);
                button.classList.toggle('border-sky-300', isOpen);
            });
        });
    </script>
@endsection

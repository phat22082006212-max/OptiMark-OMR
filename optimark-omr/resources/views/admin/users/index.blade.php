@extends('layouts.app')

@section('page_title', 'Quản lý người dùng')

@section('content')
    @php
        $statusMap = [
            'active' => [
                'label' => 'Hoạt động',
                'class' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                'icon' => 'check_circle',
            ],
            'locked' => [
                'label' => 'Đã khóa',
                'class' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                'icon' => 'lock',
            ],
            'inactive' => [
                'label' => 'Ngừng hoạt động',
                'class' =>
                    'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                'icon' => 'block',
            ],
        ];

        $hasFilter = filled($selectedRole) || filled($selectedStatus) || filled($keyword);
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Admin Dashboard',
                'url' => route('admin.dashboard'),
                'icon' => 'admin_panel_settings',
            ],
            [
                'label' => 'Người dùng',
            ],
        ]" />
        

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-sky-100 opacity-60 blur-2xl dark:bg-sky-900/40"></div>

                <div class="relative flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                <x-icon name="manage_accounts" class="text-[14px]" />
                                User Management
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['total_users'] ?? 0) }} tài khoản
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Quản lý người dùng hệ thống
                        </h1>

                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Tạo tài khoản quản trị viên, giảng viên; cập nhật thông tin, phân quyền, khóa/mở khóa và reset
                            mật khẩu.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('admin.dashboard') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="dashboard" class="text-[15px]" />
                            Dashboard
                        </a>

                        <button type="button" data-scroll-target="create-user-card"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white transition hover:bg-sky-700">
                            <x-icon name="person_add" class="text-[15px]" />
                            Tạo tài khoản
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tổng tài khoản
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['total_users'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        <x-icon name="groups" class="text-[22px]" />
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                            Hoạt động
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format($summary['active_users'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <x-icon name="check_circle" class="text-[22px]" />
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-red-700 dark:text-red-300">
                            Đã khóa
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-red-700 dark:text-red-300">
                            {{ number_format($summary['locked_users'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                        <x-icon name="lock" class="text-[22px]" />
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-violet-700 dark:text-violet-300">
                            Admin
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($summary['admin_users'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <x-icon name="admin_panel_settings" class="text-[22px]" />
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-sky-700 dark:text-sky-300">
                            Giảng viên
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-sky-700 dark:text-sky-300">
                            {{ number_format($summary['teacher_users'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        <x-icon name="school" class="text-[22px]" />
                    </div>
                </div>
            </div>
        </section>

        <section id="create-user-card" class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="person_add" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Tạo tài khoản mới
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Admin tạo tài khoản cho quản trị viên khác hoặc giảng viên vận hành chấm bài.
                        </p>
                    </div>
                </div>
            </div>

            <div class="app-card-body">
                <form id="create-user-form" method="POST" action="{{ route('admin.users.store') }}"
                    class="space-y-3 js-mail-submit" data-loading-title="Đang tạo tài khoản"
                    data-loading-message="Hệ thống đang tạo mật khẩu ngẫu nhiên và gửi email thông tin đăng nhập. Vui lòng chờ...">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-10">
                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Họ tên
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
                                placeholder="VD: Nguyễn Văn A" required>
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Email
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
                                placeholder="email@school.edu.vn" required>
                        </div>

                        <div class="xl:col-span-2">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Vai trò
                            </label>
                            <select name="role_id" required
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                                <option value="">-- Chọn --</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected((string) old('role_id') === (string) $role->id)>
                                        {{ $role->display_name ?? $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="xl:col-span-2">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Trạng thái
                            </label>
                            <select name="status" required
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                                <option value="active" @selected(old('status', 'active') === 'active')>Hoạt động</option>
                                <option value="locked" @selected(old('status') === 'locked')>Khóa</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                            Hệ thống sẽ tự tạo mật khẩu ngẫu nhiên và gửi thông tin đăng nhập đến email của người dùng.
                        </div>

                        <button type="submit"
                            class="inline-flex h-9 items-center justify-center gap-1 rounded-lg bg-sky-600 px-4 text-[11px] font-semibold text-white transition hover:bg-sky-700">
                            <x-icon name="save" class="text-[15px]" />
                            Tạo tài khoản
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('admin.users.index') }}" data-auto-filter="users-filter"
                    data-results-target="#users-results"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="table" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Danh sách tài khoản
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo vai trò, trạng thái hoặc tìm nhanh theo tên/email.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-5 xl:max-w-[900px]">
                        <select name="role"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                            <option value="">Tất cả vai trò</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}" @selected((string) $selectedRole === (string) $role->name)>
                                    {{ $role->display_name ?? $role->name }}
                                </option>
                            @endforeach
                        </select>

                        <select name="status"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                            <option value="">Tất cả trạng thái</option>
                            <option value="active" @selected($selectedStatus === 'active')>Hoạt động</option>
                            <option value="locked" @selected($selectedStatus === 'locked')>Đã khóa</option>
                        </select>

                        <input type="text" name="keyword" value="{{ $keyword }}"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
                            placeholder="Tên hoặc email...">

                        <a href="{{ route('admin.users.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="close" class="text-[14px]" />
                            Xóa lọc
                        </a>
                    </div>
                </form>
            </div>

            <div id="users-results" class="app-card-body overflow-hidden">
                @if ($users->count() > 0)
                    <div class="hidden max-h-[70vh] overflow-auto rounded-lg border border-slate-100 md:block dark:border-slate-800">
                        <table class="w-full min-w-[980px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[24%]">
                                <col class="w-[22%] hidden md:table-column">
                                <col class="w-[14%] hidden md:table-column">
                                <col class="w-[13%]">
                                <col class="w-[12%] hidden md:table-column">
                                <col class="w-[15%]">
                            </colgroup>

                            <thead
                                class="sticky top-0 z-10 bg-slate-50 text-[9px] uppercase text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)] dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">Người dùng</th>
                                    <th class="px-2 py-2 col-secondary">Email</th>
                                    <th class="px-2 py-2 col-secondary">Vai trò</th>
                                    <th class="px-2 py-2">Trạng thái</th>
                                    <th class="px-2 py-2 col-secondary">Ngày tạo</th>
                                    <th class="px-2 py-2 text-right">Thao tác</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($users as $item)
                                    @php
                                        $mainRole = $item->roles->first();
                                        $statusInfo = $statusMap[$item->status] ?? $statusMap['inactive'];
                                        $isCurrentUser = (int) auth()->id() === (int) $item->id;
                                    @endphp

                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top">
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-600 text-[11px] font-bold text-white">
                                                    {{ strtoupper(mb_substr($item->name ?? 'U', 0, 1)) }}
                                                </div>

                                                <div class="min-w-0">
                                                    <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                        title="{{ $item->name }}">
                                                        {{ $item->name }}
                                                    </div>

                                                    @if ($isCurrentUser)
                                                        <div
                                                            class="mt-0.5 text-[8px] font-bold text-sky-700 dark:text-sky-300">
                                                            Tài khoản đang đăng nhập
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top col-secondary">
                                            <div class="truncate text-slate-600 dark:text-slate-300"
                                                title="{{ $item->email }}">
                                                {{ $item->email }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top col-secondary">
                                            <span
                                                class="inline-flex rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[9px] font-bold text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                                {{ $mainRole->display_name ?? ($mainRole->name ?? 'Chưa có vai trò') }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <span
                                                class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[9px] font-bold {{ $statusInfo['class'] }}">
                                                <x-icon :name="$statusInfo['icon']" class="text-[12px]" />
                                                {{ $statusInfo['label'] }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top col-secondary text-slate-500 dark:text-slate-400">
                                            {{ optional($item->created_at)->format('d/m/Y H:i') }}
                                        </td>

                                        <td class="px-2 py-2 text-right align-top">
                                            <div class="flex justify-end gap-1">
                                                <button type="button" data-open-edit-user
                                                    data-update-url="{{ route('admin.users.update', $item) }}"
                                                    data-name="{{ $item->name }}" data-email="{{ $item->email }}"
                                                    data-role-id="{{ $mainRole->id ?? '' }}"
                                                    data-status="{{ $item->status }}"
                                                    data-is-current="{{ $isCurrentUser ? 1 : 0 }}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                    title="Sửa tài khoản">
                                                    <x-icon name="edit" class="text-[14px]" />
                                                </button>

                                                <button type="button" data-open-reset-password
                                                    data-reset-url="{{ route('admin.users.reset-password', $item) }}"
                                                    data-user-name="{{ $item->name }}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-white text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300"
                                                    title="Reset mật khẩu">
                                                    <x-icon name="password" class="text-[14px]" />
                                                </button>

                                                <form id="toggle-user-{{ $item->id }}" method="POST"
                                                    action="{{ route('admin.users.toggle-status', $item) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="button"
                                                        data-confirm-form="toggle-user-{{ $item->id }}"
                                                        data-confirm-title="{{ $item->status === 'active' ? 'Khóa tài khoản?' : 'Mở khóa tài khoản?' }}"
                                                        data-confirm-message="{{ $item->status === 'active'
                                                            ? 'Tài khoản ' . $item->name . ' sẽ không thể đăng nhập sau khi bị khóa.'
                                                            : 'Tài khoản ' . $item->name . ' sẽ được phép đăng nhập lại.' }}"
                                                        @disabled($isCurrentUser)
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border
                                                        {{ $isCurrentUser
                                                            ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300 dark:border-slate-800 dark:bg-slate-950'
                                                            : ($item->status === 'active'
                                                                ? 'border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300'
                                                                : 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300') }}"
                                                        title="{{ $item->status === 'active' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}">
                                                        <x-icon :name="$item->status === 'active' ? 'lock' : 'lock_open'" class="text-[14px]" />
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-2 md:hidden">
                        @foreach ($users as $item)
                            @php
                                $mainRole = $item->roles->first();
                                $statusInfo = $statusMap[$item->status] ?? $statusMap['inactive'];
                                $isCurrentUser = (int) auth()->id() === (int) $item->id;
                            @endphp

                            <div
                                class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-600 text-[12px] font-bold text-white">
                                            {{ strtoupper(mb_substr($item->name ?? 'U', 0, 1)) }}
                                        </div>

                                        <div class="min-w-0">
                                            <div class="truncate text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                                {{ $item->name }}
                                            </div>
                                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ $item->email }}
                                            </div>
                                        </div>
                                    </div>

                                    <span
                                        class="inline-flex shrink-0 items-center gap-1 rounded-lg border px-2 py-1 text-[10px] font-bold {{ $statusInfo['class'] }}">
                                        <x-icon :name="$statusInfo['icon']" class="text-[12px]" />
                                        {{ $statusInfo['label'] }}
                                    </span>
                                </div>

                                <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                            {{ $mainRole->display_name ?? ($mainRole->name ?? 'Chưa có vai trò') }}
                                        </span>
                                        @if ($isCurrentUser)
                                            <span class="text-[10px] font-bold text-sky-700 dark:text-sky-300">Bạn</span>
                                        @endif
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <button type="button" data-open-edit-user
                                            data-update-url="{{ route('admin.users.update', $item) }}"
                                            data-name="{{ $item->name }}" data-email="{{ $item->email }}"
                                            data-role-id="{{ $mainRole->id ?? '' }}" data-status="{{ $item->status }}"
                                            data-is-current="{{ $isCurrentUser ? 1 : 0 }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                            title="Sửa tài khoản">
                                            <x-icon name="edit" class="text-[15px]" />
                                        </button>

                                        <button type="button" data-open-reset-password
                                            data-reset-url="{{ route('admin.users.reset-password', $item) }}"
                                            data-user-name="{{ $item->name }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sky-200 bg-white text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300"
                                            title="Reset mật khẩu">
                                            <x-icon name="password" class="text-[15px]" />
                                        </button>

                                        <form id="toggle-user-{{ $item->id }}-m" method="POST"
                                            action="{{ route('admin.users.toggle-status', $item) }}">
                                            @csrf
                                            @method('PATCH')

                                            <button type="button" data-confirm-form="toggle-user-{{ $item->id }}-m"
                                                data-confirm-title="{{ $item->status === 'active' ? 'Khóa tài khoản?' : 'Mở khóa tài khoản?' }}"
                                                data-confirm-message="{{ $item->status === 'active'
                                                    ? 'Tài khoản ' . $item->name . ' sẽ không thể đăng nhập sau khi bị khóa.'
                                                    : 'Tài khoản ' . $item->name . ' sẽ được phép đăng nhập lại.' }}"
                                                @disabled($isCurrentUser)
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border
                                                {{ $isCurrentUser
                                                    ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300 dark:border-slate-800 dark:bg-slate-950'
                                                    : ($item->status === 'active'
                                                        ? 'border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300'
                                                        : 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300') }}"
                                                title="{{ $item->status === 'active' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}">
                                                <x-icon :name="$item->status === 'active' ? 'lock' : 'lock_open'" class="text-[15px]" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3">
                        {{ $users->links() }}
                    </div>
                @else
                    <div
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <x-icon name="manage_accounts" class="text-[24px]" />
                        </div>

                        <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            Chưa có tài khoản phù hợp
                        </div>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Hãy thay đổi bộ lọc hoặc tạo tài khoản mới.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- Edit user modal --}}
    <div id="edit-user-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/50 px-4">
        <div
            class="w-full max-w-[560px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    Cập nhật tài khoản
                </h3>
            </div>

            <form id="edit-user-form" method="POST" action="">
                @csrf
                @method('PUT')

                <div class="space-y-3 px-4 py-3">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Họ tên
                            </label>
                            <input type="text" name="name" id="edit-user-name"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                required>
                        </div>

                        <div>
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Email
                            </label>
                            <input type="email" name="email" id="edit-user-email"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                required>
                        </div>

                        <div>
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Vai trò
                            </label>
                            <select name="role_id" id="edit-user-role"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}">
                                        {{ $role->display_name ?? $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Trạng thái
                            </label>
                            <select name="status" id="edit-user-status"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                required>
                                <option value="active">Hoạt động</option>
                                <option value="locked">Khóa</option>
                            </select>
                        </div>
                    </div>

                    <div id="edit-current-user-note"
                        class="hidden rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[10px] font-semibold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        Đây là tài khoản đang đăng nhập. Không nên đổi trạng thái thành khóa.
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    <button type="button" data-close-modal="edit-user-modal"
                        class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        Hủy
                    </button>

                    <button type="submit"
                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white hover:bg-sky-700">
                        <x-icon name="save" class="text-[14px]" />
                        Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reset password modal --}}
    <div id="reset-password-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/50 px-4">
        <div
            class="w-full max-w-[420px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    Reset mật khẩu
                </h3>
            </div>

            <form id="reset-password-form" method="POST" action="" class="js-mail-submit"
                data-loading-title="Đang reset mật khẩu"
                data-loading-message="Hệ thống đang tạo mật khẩu tạm thời mới và gửi email cho người dùng. Vui lòng chờ...">
                @csrf
                @method('PATCH')

                <div class="space-y-3 px-4 py-3">
                    <div
                        class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] leading-5 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        Hệ thống sẽ tự tạo mật khẩu tạm thời mới và gửi trực tiếp đến email của
                        <span id="reset-user-name" class="font-bold"></span>.
                        Admin không nhìn thấy mật khẩu mới.
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    <button type="button" data-close-modal="reset-password-modal"
                        class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        Hủy
                    </button>

                    <button type="submit"
                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white hover:bg-sky-700">
                        <x-icon name="password" class="text-[14px]" />
                        Tạo & gửi mật khẩu mới
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Confirm modal --}}
    <div id="admin-confirm-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/50 px-4">
        <div
            class="w-full max-w-[420px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 id="admin-confirm-title" class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    Xác nhận thao tác
                </h3>
            </div>

            <div class="px-4 py-3">
                <p id="admin-confirm-message" class="text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                    Bạn có chắc muốn thực hiện thao tác này?
                </p>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                <button type="button" id="btn-admin-confirm-cancel"
                    class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    Hủy
                </button>

                <button type="button" id="btn-admin-confirm-submit"
                    class="inline-flex h-8 items-center justify-center rounded-lg bg-red-700 px-3 text-[11px] font-semibold text-white hover:bg-red-800">
                    Xác nhận
                </button>
            </div>
        </div>
    </div>

    <div id="mail-loading-modal"
        class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[360px] rounded-lg border border-slate-200 bg-white p-5 text-center shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div
                class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                <x-icon name="progress_activity" class="animate-spin text-[25px]" />
            </div>

            <div id="mail-loading-title" class="mt-3 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                Đang xử lý
            </div>

            <p id="mail-loading-message" class="mt-1 text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                Vui lòng chờ trong giây lát...
            </p>

            <div class="mt-3 text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                Không tắt trang hoặc bấm thao tác khác trong lúc gửi email.
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mailLoadingModal = document.getElementById('mail-loading-modal');
            const mailLoadingTitle = document.getElementById('mail-loading-title');
            const mailLoadingMessage = document.getElementById('mail-loading-message');

            const showMailLoading = (title, message) => {
                if (!mailLoadingModal) {
                    return;
                }

                if (mailLoadingTitle) {
                    mailLoadingTitle.textContent = title || 'Đang xử lý';
                }

                if (mailLoadingMessage) {
                    mailLoadingMessage.textContent = message || 'Vui lòng chờ trong giây lát...';
                }

                mailLoadingModal.classList.remove('hidden');
                mailLoadingModal.classList.add('flex');

                document.body.classList.add('overflow-hidden');
            };

            document.querySelectorAll('.js-mail-submit').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }

                    form.dataset.submitting = '1';

                    showMailLoading(
                        form.dataset.loadingTitle,
                        form.dataset.loadingMessage
                    );

                    form.querySelectorAll('button[type="submit"]').forEach((button) => {
                        button.disabled = true;
                        button.classList.add('opacity-70', 'cursor-not-allowed');
                    });
                });
            });

            const showModal = (id) => {
                const modal = document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            const closeModal = (id) => {
                const modal = document.getElementById(id);

                if (!modal) {
                    return;
                }

                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.querySelectorAll('[data-close-modal]').forEach((button) => {
                button.addEventListener('click', () => {
                    closeModal(button.dataset.closeModal);
                });
            });

            document.querySelectorAll('[data-scroll-target]').forEach((button) => {
                button.addEventListener('click', () => {
                    const target = document.getElementById(button.dataset.scrollTarget);

                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start',
                        });
                    }
                });
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-open-edit-user]');

                if (!button) {
                    return;
                }

                const form = document.getElementById('edit-user-form');
                const nameInput = document.getElementById('edit-user-name');
                const emailInput = document.getElementById('edit-user-email');
                const roleSelect = document.getElementById('edit-user-role');
                const statusSelect = document.getElementById('edit-user-status');
                const currentNote = document.getElementById('edit-current-user-note');

                form.action = button.dataset.updateUrl || '';
                nameInput.value = button.dataset.name || '';
                emailInput.value = button.dataset.email || '';
                roleSelect.value = button.dataset.roleId || '';
                statusSelect.value = button.dataset.status || 'active';

                if (button.dataset.isCurrent === '1') {
                    currentNote.classList.remove('hidden');
                } else {
                    currentNote.classList.add('hidden');
                }

                showModal('edit-user-modal');
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-open-reset-password]');

                if (!button) {
                    return;
                }

                const form = document.getElementById('reset-password-form');
                const nameEl = document.getElementById('reset-user-name');

                form.action = button.dataset.resetUrl || '';
                nameEl.textContent = button.dataset.userName || '';

                showModal('reset-password-modal');
            });

            const confirmModal = document.getElementById('admin-confirm-modal');
            const confirmTitle = document.getElementById('admin-confirm-title');
            const confirmMessage = document.getElementById('admin-confirm-message');
            const confirmCancel = document.getElementById('btn-admin-confirm-cancel');
            const confirmSubmit = document.getElementById('btn-admin-confirm-submit');
            let targetForm = null;

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-confirm-form]');

                if (!button) {
                    return;
                }

                targetForm = document.getElementById(button.dataset.confirmForm);

                if (!targetForm) {
                    return;
                }

                confirmTitle.textContent = button.dataset.confirmTitle || 'Xác nhận thao tác';
                confirmMessage.textContent = button.dataset.confirmMessage ||
                    'Bạn có chắc muốn thực hiện thao tác này?';

                showModal('admin-confirm-modal');
            });

            confirmCancel?.addEventListener('click', () => {
                targetForm = null;
                closeModal('admin-confirm-modal');
            });

            confirmModal?.addEventListener('click', (event) => {
                if (event.target === confirmModal) {
                    targetForm = null;
                    closeModal('admin-confirm-modal');
                }
            });

            confirmSubmit?.addEventListener('click', () => {
                if (targetForm) {
                    targetForm.submit();
                }
            });

            ['edit-user-modal', 'reset-password-modal'].forEach((modalId) => {
                const modal = document.getElementById(modalId);

                modal?.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        closeModal(modalId);
                    }
                });
            });
        });
    </script>
@endsection

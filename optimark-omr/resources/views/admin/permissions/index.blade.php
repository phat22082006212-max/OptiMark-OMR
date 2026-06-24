@extends('layouts.app')

@section('title', 'Phân quyền hệ thống')

@section('content')
    @php
        $assignedPermissionIds = $assignedPermissionIds ?? [];
        $adminOnlyPermissionIds = collect($adminOnlyPermissionIds ?? []);
        $adminRoleIds = collect($adminRoleIds ?? []);
        $rolePermissionCounts = $rolePermissionCounts ?? [];
        $totalPermissions = $totalPermissions ?? collect($permissionGroups)->flatten(1)->count();
        $totalGroups = $totalGroups ?? collect($permissionGroups)->count();
    @endphp

    <div class="admin-permissions-page space-y-3 px-3 py-3 text-slate-900 dark:text-slate-100">
        <div class="border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-950">
            <div
                class="flex flex-col gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white">
                        <span class="material-symbols-outlined text-[20px]">admin_panel_settings</span>
                    </div>

                    <div class="min-w-0">
                        <h1 class="text-[17px] font-extrabold text-slate-900 dark:text-slate-100">
                            Phân quyền hệ thống
                        </h1>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Quản lý quyền truy cập theo vai trò bằng bảng ma trận.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined pointer-events-none absolute left-2 top-1/2 -translate-y-1/2 text-[17px] text-slate-400">
                            search
                        </span>
                        <input id="permissionSearch" type="search" placeholder="Tìm quyền..."
                            class="h-9 w-[230px] rounded-[2px] border border-slate-300 bg-white pl-8 pr-3 text-xs font-medium text-slate-700 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500">
                    </div>

                    <a href="{{ route('admin.users.index') }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-[2px] border border-slate-300 bg-white px-3 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-900">
                        <span class="material-symbols-outlined text-[17px]">group</span>
                        Người dùng
                    </a>

                    <button form="permissionMatrixForm" type="submit"
                        class="inline-flex h-9 items-center gap-1.5 rounded-[2px] bg-blue-700 px-3 text-xs font-bold text-white transition hover:bg-blue-800">
                        <span class="material-symbols-outlined text-[17px]">save</span>
                        Lưu phân quyền
                    </button>
                </div>
            </div>

            @if (session('success'))
                <div
                    class="border-b border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div
                    class="border-b border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid gap-2 p-3 lg:grid-cols-4">
                <div class="border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-[10px] font-extrabold uppercase tracking-wide text-slate-400">
                        Vai trò
                    </div>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($roles as $role)
                            @php
                                $isAdminRole = $adminRoleIds->contains((int) $role->id);
                            @endphp
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-slate-200 bg-white px-2 py-1 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                                <span class="material-symbols-outlined text-[14px]">
                                    {{ $isAdminRole ? 'shield_person' : 'person' }}
                                </span>
                                {{ $role->display_name ?: $role->name }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-[10px] font-extrabold uppercase tracking-wide text-slate-400">
                        Nguyên tắc
                    </div>
                    <p class="mt-1.5 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                        Admin luôn giữ toàn bộ quyền để tránh tự khóa. Quyền quản trị không cấp cho vai trò khác.
                    </p>
                </div>

                <div class="border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-[10px] font-extrabold uppercase tracking-wide text-slate-400">
                        Thống kê
                    </div>
                    <div class="mt-1.5 grid grid-cols-3 gap-2 text-center">
                        <div class="bg-white px-2 py-1.5 dark:bg-slate-950">
                            <div class="text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ $roles->count() }}
                            </div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400">Vai trò</div>
                        </div>
                        <div class="bg-white px-2 py-1.5 dark:bg-slate-950">
                            <div class="text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ $totalPermissions }}
                            </div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400">Quyền</div>
                        </div>
                        <div class="bg-white px-2 py-1.5 dark:bg-slate-950">
                            <div class="text-sm font-extrabold text-slate-900 dark:text-slate-100">{{ $totalGroups }}</div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400">Nhóm</div>
                        </div>
                    </div>
                </div>

                <div class="border border-blue-200 bg-blue-50 px-3 py-2 dark:border-blue-900/70 dark:bg-blue-950/30">
                    <div class="text-[10px] font-extrabold uppercase tracking-wide text-blue-500 dark:text-blue-300">
                        Trạng thái quyền
                    </div>
                    <div class="mt-2 space-y-1">
                        @foreach ($roles as $role)
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="truncate font-semibold text-slate-700 dark:text-slate-200">
                                    {{ $role->display_name ?: $role->name }}
                                </span>
                                <span class="font-mono font-bold text-blue-700 dark:text-blue-300">
                                    {{ $rolePermissionCounts[$role->id] ?? 0 }}/{{ $totalPermissions }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <form id="permissionMatrixForm" action="{{ route('admin.permissions.update') }}" method="POST"
            class="border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-950">
            @csrf
            @method('PUT')

            {{-- Desktop: bảng ma trận --}}
            <div class="permission-table-wrap hidden overflow-x-auto overflow-y-visible md:block">
                <table class="permission-table w-full min-w-[920px] border-collapse text-[12px]">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100 dark:border-slate-800 dark:bg-slate-900">
                            <th
                                class="sticky left-0 z-20 w-[42%] bg-slate-100 px-3 py-2.5 text-left text-[10px] font-extrabold uppercase tracking-wide text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                                Quyền
                            </th>

                            @foreach ($roles as $role)
                                <th
                                    class="w-[150px] px-3 py-2.5 text-center text-[10px] font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    {{ $role->display_name ?: $role->name }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($permissionGroups as $groupName => $permissions)
                            <tr class="permission-group-row">
                                <td colspan="{{ $roles->count() + 1 }}"
                                    class="sticky left-0 z-10 border-b border-blue-100 bg-blue-50 px-3 py-2 dark:border-blue-900/60 dark:bg-blue-950/30">
                                    <div
                                        class="flex items-center gap-2 text-xs font-extrabold text-blue-800 dark:text-blue-200">
                                        <span class="material-symbols-outlined text-[17px]">folder_managed</span>
                                        {{ $groupName }}
                                        <span
                                            class="rounded-[2px] bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-900/50 dark:text-blue-200">
                                            {{ $permissions->count() }} quyền
                                        </span>
                                    </div>
                                </td>
                            </tr>

                            @foreach ($permissions as $permission)
                                @php
                                    $permissionCode = $permission->name;
                                    $permissionName = $permission->display_name ?: $permission->name;
                                    $permissionDescription = $permission->description ?? '';
                                    $isAdminOnly = $adminOnlyPermissionIds->contains((int) $permission->id);
                                    $searchText = mb_strtolower(
                                        $groupName .
                                            ' ' .
                                            $permissionCode .
                                            ' ' .
                                            $permissionName .
                                            ' ' .
                                            $permissionDescription,
                                    );
                                @endphp

                                <tr class="permission-row permission-search-item border-b border-slate-100 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900/80"
                                    data-search="{{ $searchText }}">
                                    <td class="sticky left-0 z-10 bg-white px-3 py-2.5 align-middle dark:bg-slate-950">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                                    {{ $permissionName }}
                                                </div>
                                                <div class="mt-0.5 font-mono text-[10px] font-semibold text-slate-400">
                                                    {{ $permissionCode }}
                                                </div>
                                                @if ($permissionDescription)
                                                    <div
                                                        class="mt-1 text-[11px] leading-4 text-slate-500 dark:text-slate-400">
                                                        {{ $permissionDescription }}
                                                    </div>
                                                @endif
                                            </div>

                                            @if ($isAdminOnly)
                                                <span
                                                    class="inline-flex shrink-0 items-center gap-1 rounded-[2px] bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-950/30 dark:text-amber-300">
                                                    <span class="material-symbols-outlined text-[13px]">lock</span>
                                                    Quản trị
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    @foreach ($roles as $role)
                                        @php
                                            $roleAssignedIds = collect($assignedPermissionIds[$role->id] ?? []);
                                            $checked = $roleAssignedIds->contains((int) $permission->id);
                                            $isAdminRole = $adminRoleIds->contains((int) $role->id);
                                            $disabled = $isAdminRole || (!$isAdminRole && $isAdminOnly);
                                        @endphp

                                        <td class="px-3 py-2.5 text-center align-middle">
                                            <label class="permission-toggle inline-flex items-center justify-center">
                                                <input type="checkbox" class="permission-control"
                                                    data-control-view="desktop" data-locked="{{ $disabled ? '1' : '0' }}"
                                                    name="permissions[{{ $role->id }}][]"
                                                    value="{{ $permission->id }}" @checked($checked || $isAdminRole)
                                                    @disabled($disabled)>
                                                <span class="track">
                                                    <span class="dot"></span>
                                                </span>
                                            </label>

                                            @if ($isAdminRole)
                                                <div class="mt-1 text-[10px] font-semibold text-slate-400">Mặc định</div>
                                            @elseif($isAdminOnly)
                                                <div class="mt-1 text-[10px] font-semibold text-slate-400">Chỉ Admin</div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="{{ $roles->count() + 1 }}"
                                    class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Chưa có quyền nào trong hệ thống.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile: card quyền, không scroll ngang --}}
            <div class="permission-mobile-wrap space-y-2 p-2 md:hidden">
                @forelse($permissionGroups as $groupName => $permissions)
                    <section
                        class="permission-mobile-group overflow-hidden border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
                        <div
                            class="border-b border-blue-100 bg-blue-50 px-3 py-2 dark:border-blue-900/60 dark:bg-blue-950/30">
                            <div
                                class="flex items-center gap-2 text-[12px] font-extrabold text-blue-800 dark:text-blue-200">
                                <span class="material-symbols-outlined text-[16px]">folder_managed</span>
                                <span class="min-w-0 flex-1 truncate">{{ $groupName }}</span>
                                <span
                                    class="rounded-[2px] bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-900/50 dark:text-blue-200">
                                    {{ $permissions->count() }} quyền
                                </span>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($permissions as $permission)
                                @php
                                    $permissionCode = $permission->name;
                                    $permissionName = $permission->display_name ?: $permission->name;
                                    $permissionDescription = $permission->description ?? '';
                                    $isAdminOnly = $adminOnlyPermissionIds->contains((int) $permission->id);
                                    $searchText = mb_strtolower(
                                        $groupName .
                                            ' ' .
                                            $permissionCode .
                                            ' ' .
                                            $permissionName .
                                            ' ' .
                                            $permissionDescription,
                                    );
                                @endphp

                                <div class="permission-mobile-card permission-search-item px-3 py-3"
                                    data-search="{{ $searchText }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-[12px] font-extrabold text-slate-800 dark:text-slate-100">
                                                {{ $permissionName }}
                                            </div>
                                            <div
                                                class="mt-0.5 break-all font-mono text-[10px] font-semibold text-slate-400">
                                                {{ $permissionCode }}
                                            </div>
                                        </div>

                                        @if ($isAdminOnly)
                                            <span
                                                class="inline-flex shrink-0 items-center gap-1 rounded-[2px] bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-950/30 dark:text-amber-300">
                                                <span class="material-symbols-outlined text-[13px]">lock</span>
                                                Quản trị
                                            </span>
                                        @endif
                                    </div>

                                    @if ($permissionDescription)
                                        <div class="mt-1 text-[11px] leading-4 text-slate-500 dark:text-slate-400">
                                            {{ $permissionDescription }}
                                        </div>
                                    @endif

                                    <div class="mt-3 grid grid-cols-3 gap-2">
                                        @foreach ($roles as $role)
                                            @php
                                                $roleAssignedIds = collect($assignedPermissionIds[$role->id] ?? []);
                                                $checked = $roleAssignedIds->contains((int) $permission->id);
                                                $isAdminRole = $adminRoleIds->contains((int) $role->id);
                                                $disabled = $isAdminRole || (!$isAdminRole && $isAdminOnly);
                                            @endphp

                                            <div
                                                class="flex min-w-0 flex-col items-center justify-center gap-1 rounded-[2px] border border-slate-200 bg-slate-50 px-1.5 py-2 dark:border-slate-800 dark:bg-slate-900">
                                                <div
                                                    class="max-w-full truncate text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                                    {{ $role->display_name ?: $role->name }}
                                                </div>

                                                <label class="permission-toggle inline-flex items-center justify-center">
                                                    <input type="checkbox" class="permission-control"
                                                        data-control-view="mobile"
                                                        data-locked="{{ $disabled ? '1' : '0' }}"
                                                        name="permissions[{{ $role->id }}][]"
                                                        value="{{ $permission->id }}" @checked($checked || $isAdminRole)
                                                        @disabled($disabled)>
                                                    <span class="track">
                                                        <span class="dot"></span>
                                                    </span>
                                                </label>

                                                @if ($isAdminRole)
                                                    <div class="text-[9px] font-semibold text-slate-400">Mặc định</div>
                                                @elseif($isAdminOnly)
                                                    <div class="text-[9px] font-semibold text-slate-400">Chỉ Admin</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div
                        class="border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                        Chưa có quyền nào trong hệ thống.
                    </div>
                @endforelse
            </div>

            <div
                class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Bấm lưu để cập nhật bảng <span class="font-mono font-semibold">permission_role</span>.
                </p>

                <button type="submit"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-[2px] bg-blue-700 px-3 text-xs font-bold text-white transition hover:bg-blue-800">
                    <span class="material-symbols-outlined text-[17px]">save</span>
                    Lưu phân quyền
                </button>
            </div>
        </form>
    </div>

    <style>
        .admin-permissions-page {
            max-width: none;
        }

        .permission-table th,
        .permission-table td {
            white-space: normal;
        }

        .permission-toggle input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .permission-toggle .track {
            position: relative;
            display: inline-flex;
            width: 38px;
            height: 22px;
            border-radius: 999px;
            background: #d7dee8;
            transition: all 0.16s ease;
            cursor: pointer;
        }

        .permission-toggle .dot {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 18px;
            height: 18px;
            border-radius: 999px;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.25);
            transition: all 0.16s ease;
        }

        .permission-toggle input:checked+.track {
            background: #2563eb;
        }

        .permission-toggle input:checked+.track .dot {
            transform: translateX(16px);
        }

        .permission-toggle input:disabled+.track {
            opacity: 0.52;
            cursor: not-allowed;
        }

        .dark .permission-toggle .track {
            background: #475569;
        }

        .dark .permission-toggle input:checked+.track {
            background: #2563eb;
        }

        .dark .permission-toggle .dot {
            background: #f8fafc;
        }

        .permission-search-item.is-hidden,
        .permission-group-row.is-empty,
        .permission-mobile-group.is-empty {
            display: none;
        }

        @media (max-width: 767px) {
            .admin-permissions-page {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
                overflow-x: hidden;
            }

            .permission-toggle .track {
                width: 34px;
                height: 20px;
            }

            .permission-toggle .dot {
                width: 16px;
                height: 16px;
            }

            .permission-toggle input:checked+.track .dot {
                transform: translateX(14px);
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('permissionSearch');
            const searchItems = Array.from(document.querySelectorAll('.permission-search-item'));
            const desktopGroups = Array.from(document.querySelectorAll('.permission-group-row'));
            const mobileGroups = Array.from(document.querySelectorAll('.permission-mobile-group'));
            const controls = Array.from(document.querySelectorAll('.permission-control'));

            function isMobileView() {
                return window.matchMedia('(max-width: 767px)').matches;
            }

            function syncControlState() {
                const currentView = isMobileView() ? 'mobile' : 'desktop';

                controls.forEach(function(control) {
                    const locked = control.dataset.locked === '1';
                    const view = control.dataset.controlView;

                    if (locked) {
                        control.disabled = true;
                        return;
                    }

                    control.disabled = view !== currentView;
                });
            }

            function updateGroupVisibility() {
                desktopGroups.forEach(function(groupRow) {
                    let hasVisiblePermission = false;
                    let next = groupRow.nextElementSibling;

                    while (next && !next.classList.contains('permission-group-row')) {
                        if (next.classList.contains('permission-search-item') && !next.classList.contains(
                                'is-hidden')) {
                            hasVisiblePermission = true;
                            break;
                        }

                        next = next.nextElementSibling;
                    }

                    groupRow.classList.toggle('is-empty', !hasVisiblePermission);
                });

                mobileGroups.forEach(function(group) {
                    const visibleCards = group.querySelectorAll('.permission-search-item:not(.is-hidden)');
                    group.classList.toggle('is-empty', visibleCards.length === 0);
                });
            }

            function applySearch() {
                const keyword = input ? input.value.trim().toLowerCase() : '';

                searchItems.forEach(function(item) {
                    const content = item.dataset.search || '';
                    item.classList.toggle('is-hidden', keyword !== '' && !content.includes(keyword));
                });

                updateGroupVisibility();
            }

            syncControlState();
            applySearch();

            if (input) {
                input.addEventListener('input', applySearch);
            }

            window.addEventListener('resize', syncControlState);
        });
    </script>
@endsection

@php
    $user = auth()->user();

    $isAdmin = $user?->roles?->contains('name', 'admin') ?? false;
    $isTeacher = $user?->roles?->contains('name', 'teacher') ?? false;
    $isStudent = $user?->roles?->contains('name', 'student') ?? false;
    $can = fn (?string $permission = null) => $permission === null || ($user?->hasPermission($permission) ?? false);

    $displayAppName = trim((string) ($appDisplayName ?? 'OptiMark OMR')) ?: 'OptiMark OMR';
    $displaySchoolName = trim((string) ($schoolName ?? 'Academic Grading')) ?: 'Academic Grading';

    if ($isAdmin) {
        $sidebarGroups = [
            [
                'title' => 'Tổng quan',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'dashboard',
                        'url' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard'),
                    ],
                ],
            ],
            [
                'title' => 'Quản trị hệ thống',
                'items' => [
                    [
                        'label' => 'Người dùng',
                        'icon' => 'manage_accounts',
                        'url' => route('admin.users.index'),
                        'active' => request()->routeIs('admin.users.*'),
                        'permission' => 'user.manage',
                    ],
                    [
                        'label' => 'Phân quyền',
                        'icon' => 'admin_panel_settings',
                        'url' => route('admin.permissions.index'),
                        'active' => request()->routeIs('admin.permissions.*'),
                        'permission' => 'permission.manage',
                    ],
                    [
                        'label' => 'Kho sinh viên',
                        'icon' => 'groups',
                        'url' => route('admin.students.index'),
                        'active' => request()->routeIs('admin.students.*'),
                        'permission' => 'school_students.view',
                    ],
                    [
                        'label' => 'Học phần',
                        'icon' => 'menu_book',
                        'url' => route('admin.subjects.index'),
                        'active' => request()->routeIs('admin.subjects.*'),
                    ],
                    [
                        'label' => 'Nhật ký',
                        'icon' => 'history',
                        'url' => route('admin.logs.index'),
                        'active' => request()->routeIs('admin.logs.*'),
                        'permission' => 'system.log.view',
                    ],
                ],
            ],
        ];
    } elseif ($isTeacher) {
        $sidebarGroups = [
            [
                'title' => 'Tổng quan',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'dashboard',
                        'url' => route('teacher.dashboard'),
                        'active' => request()->routeIs('teacher.dashboard'),
                    ],
                ],
            ],
            [
                'title' => 'Thiết lập kỳ thi',
                'items' => [
                    [
                        'label' => 'Kỳ thi',
                        'icon' => 'description',
                        'url' => route('teacher.exams.index'),
                        'active' => request()->routeIs('teacher.exams.*') || request()->routeIs('teacher.exam-codes.*'),
                        'permission' => 'exam.view',
                    ],
                ],
            ],
            [
                'title' => 'Xử lý bài làm',
                'items' => [
                    [
                        'label' => 'Chấm bài',
                        'icon' => 'fact_check',
                        'url' => route('teacher.grading.index'),
                        'active' => request()->routeIs('teacher.grading.*'),
                        'permission' => 'submission.upload',
                    ],
                ],
            ],
            [
                'title' => 'Kết quả',
                'items' => [
                    [
                        'label' => 'Kết quả',
                        'icon' => 'analytics',
                        'url' => route('teacher.results.index'),
                        'active' => request()->routeIs('teacher.results.*'),
                        'permission' => 'result.view',
                    ],
                ],
            ],
            [
                'title' => 'Hỗ trợ',
                'items' => [
                    [
                        'label' => 'Trợ lý AI',
                        'icon' => 'smart_toy',
                        'url' => route('teacher.assistant.index'),
                        'active' => request()->routeIs('teacher.assistant.*'),
                    ],
                ],
            ],
        ];
    } elseif ($isStudent) {
        $sidebarGroups = [
            [
                'title' => 'Tổng quan',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'dashboard',
                        'url' => route('student.dashboard'),
                        'active' => request()->routeIs('student.dashboard'),
                    ],
                    [
                        'label' => 'Kết quả',
                        'icon' => 'analytics',
                        'url' => route('student.results.index'),
                        'active' => request()->routeIs('student.results.*'),
                        'permission' => 'student.score.view',
                    ],
                ],
            ],
        ];
    } else {
        $sidebarGroups = [
            [
                'title' => 'Tổng quan',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'dashboard',
                        'url' => route('dashboard'),
                        'active' => request()->routeIs('dashboard'),
                    ],
                ],
            ],
        ];
    }

    $roleLabel =
        $user?->roles?->pluck('display_name')->first() ?? ($user?->roles?->pluck('name')->first() ?? 'Tài khoản');

    $brandIcon = $isAdmin ? 'admin_panel_settings' : ($isStudent ? 'school' : 'fact_check');
    $brandTitle = $isAdmin ? $displayAppName . ' Admin' : ($isStudent ? $displayAppName . ' Student' : $displayAppName);
    $brandSubtitle = $displaySchoolName;

    $profileUrl = $isStudent && Route::has('student.profile') ? route('student.profile') : route('profile.edit');

    $profileActive = $isStudent ? request()->routeIs('student.profile') : request()->routeIs('profile.*');

    $mobileNavItems = collect($sidebarGroups)->flatMap(fn($group) => $group['items'])->values()->all();

    $mobileNavItems[] = [
        'label' => 'Hồ sơ',
        'icon' => 'person',
        'url' => $profileUrl,
        'active' => $profileActive,
    ];
@endphp

<header id="mobile-top-bar"
    class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 px-3 py-2 shadow-sm backdrop-blur dark:border-slate-800 dark:bg-slate-950/95 xl:hidden">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white shadow-sm">
                <span class="material-symbols-outlined text-[20px]">{{ $brandIcon }}</span>
            </div>

            <div class="min-w-0">
                <div class="truncate text-[13px] font-extrabold leading-4 text-slate-900 dark:text-slate-100">
                    {{ $brandTitle }}
                </div>
                <div class="truncate text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                    {{ $brandSubtitle }}
                </div>
            </div>
        </a>

        <a href="{{ $profileUrl }}"
            class="flex min-w-0 items-center gap-2 rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1.5 text-left dark:border-slate-800 dark:bg-slate-900">
            <div
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-[11px] font-extrabold text-white">
                {{ strtoupper(mb_substr($user->name ?? 'U', 0, 1)) }}
            </div>

            <div class="hidden min-w-0 sm:block">
                <div class="max-w-[130px] truncate text-[11px] font-bold text-slate-800 dark:text-slate-100">
                    {{ $user->name ?? 'Người dùng' }}
                </div>
                <div class="max-w-[130px] truncate text-[9px] text-slate-500 dark:text-slate-400">
                    {{ $roleLabel }}
                </div>
            </div>

            <span class="material-symbols-outlined text-[15px] text-slate-400">chevron_right</span>
        </a>
    </div>
</header>

<aside id="app-sidebar"
    class="fixed inset-y-0 left-0 z-40 hidden w-[16rem] flex-col border-r border-slate-200 bg-white text-slate-800 transition-all duration-200 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 xl:flex">

    <button id="btn-sidebar-collapse" type="button"
        class="absolute -right-3 top-5 z-50 hidden h-6 w-6 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-blue-300 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-blue-500 dark:hover:text-blue-200 xl:inline-flex"
        title="Thu gọn / mở rộng menu">
        <span class="material-symbols-outlined text-[16px] transition-transform">keyboard_double_arrow_left</span>
    </button>

    <div class="flex h-14 items-center border-b border-slate-200 px-3 dark:border-slate-800">
        <a href="{{ route('dashboard') }}" class="sidebar-brand flex min-w-0 items-center gap-2 overflow-hidden">
            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white">
                <span class="material-symbols-outlined text-[16px]">{{ $brandIcon }}</span>
            </div>

            <div class="sidebar-label min-w-0">
                <div class="truncate text-[12px] font-extrabold leading-4 text-blue-800 dark:text-blue-200">
                    {{ $brandTitle }}
                </div>
                <div class="truncate text-[9px] font-medium text-slate-500 dark:text-slate-400">
                    {{ $brandSubtitle }}
                </div>
            </div>
        </a>
    </div>

    <nav class="flex-1 overflow-y-auto px-2 py-3">
        <div class="space-y-4">
            @foreach ($sidebarGroups as $group)
                <div class="sidebar-group">
                    <div
                        class="sidebar-label mb-1 px-3 text-[9px] font-extrabold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500">
                        {{ $group['title'] }}
                    </div>

                    <div class="space-y-1">
                        @foreach ($group['items'] as $item)
                            <a href="{{ $item['url'] }}"
                                class="sidebar-item flex items-center gap-3 rounded-[2px] px-3 py-2 text-[11px] font-semibold transition
                                {{ $item['active']
                                    ? 'bg-blue-700 text-white shadow-sm dark:bg-blue-600 dark:text-white'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                <span class="material-symbols-outlined shrink-0 text-[17px]">
                                    {{ $item['icon'] }}
                                </span>

                                <span class="sidebar-label min-w-0 flex-1 truncate">
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </nav>

    <div class="relative border-t border-slate-200 p-2 dark:border-slate-800">
        <button id="btn-account-menu" type="button"
            class="sidebar-user flex w-full items-center gap-2 rounded-[2px] border border-slate-200 bg-slate-50 p-2 text-left transition hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800">
            <div
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-[11px] font-bold text-white">
                {{ strtoupper(mb_substr($user->name ?? 'U', 0, 1)) }}
            </div>

            <div class="sidebar-label min-w-0 flex-1">
                <div class="truncate text-[11px] font-bold text-slate-800 dark:text-slate-100">
                    {{ $user->name ?? 'Người dùng' }}
                </div>
                <div class="truncate text-[9px] text-slate-500 dark:text-slate-400">
                    {{ $user->email ?? '' }}
                </div>
            </div>

            <span class="material-symbols-outlined sidebar-label text-[15px] text-slate-400">
                expand_more
            </span>
        </button>

        <div id="account-menu"
            class="absolute bottom-[4.2rem] left-2 right-2 z-50 hidden rounded-[2px] border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-100 px-2 py-2 dark:border-slate-800">
                <div class="truncate text-[11px] font-bold text-slate-800 dark:text-slate-100">
                    {{ $user->name ?? 'Người dùng' }}
                </div>
                <div class="truncate text-[9px] text-slate-500 dark:text-slate-400">
                    {{ $roleLabel }}
                </div>
            </div>

            <a href="{{ $profileUrl }}"
                class="mt-1 flex items-center gap-2 rounded-[2px] px-2 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                <span class="material-symbols-outlined text-[15px]">person</span>
                Hồ sơ cá nhân
            </a>

            <a href="{{ route('dashboard') }}"
                class="flex items-center gap-2 rounded-[2px] px-2 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                <span class="material-symbols-outlined text-[15px]">dashboard</span>
                Về dashboard
            </a>
            @if ($isAdmin && Route::has('admin.settings.index'))
                <a href="{{ route('admin.settings.index') }}"
                    class="flex items-center gap-2 rounded-[2px] px-2 py-1.5 text-[11px] font-medium transition
        {{ request()->routeIs('admin.settings.*')
            ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300'
            : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">
                    <span class="material-symbols-outlined text-[15px]">settings</span>
                    Cấu hình hệ thống
                </a>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full items-center gap-2 rounded-[2px] px-2 py-1.5 text-[11px] font-medium text-red-700 hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-950/40">
                    <span class="material-symbols-outlined text-[15px]">logout</span>
                    Đăng xuất
                </button>
            </form>
        </div>
    </div>
</aside>

<nav id="mobile-bottom-nav"
    class="pointer-events-none fixed inset-x-0 bottom-0 z-50 px-4 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] xl:hidden">
    <div
        class="pointer-events-auto mx-auto flex h-[64px] max-w-[350px] items-center justify-around rounded-[32px] border border-white/80 bg-white/95 px-2 shadow-[0_16px_45px_rgba(15,23,42,0.22)] backdrop-blur-2xl">
        @foreach ($mobileNavItems as $item)
            <a href="{{ $item['url'] }}"
                class="mobile-dock-item {{ $item['active'] ? 'is-active' : '' }} relative flex h-full flex-1 flex-col items-center justify-end gap-0.5 pb-2 text-center">

                @if ($item['active'])
                    <span
                        class="absolute -top-4 flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-blue-600 via-indigo-600 to-violet-600 text-white shadow-[0_12px_24px_rgba(79,70,229,0.42)] ring-[5px] ring-slate-100">
                        <span class="material-symbols-outlined text-[22px]">
                            {{ $item['icon'] }}
                        </span>
                    </span>

                    <span
                        class="mt-7 max-w-[72px] truncate text-[9px] font-extrabold uppercase tracking-wide text-indigo-700">
                        {{ $item['label'] }}
                    </span>
                @else
                    <span
                        class="mobile-dock-icon flex h-9 w-9 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                        <span class="material-symbols-outlined text-[20px]">
                            {{ $item['icon'] }}
                        </span>
                    </span>

                    <span class="max-w-[72px] truncate text-[8px] font-bold uppercase tracking-wide text-slate-400">
                        {{ $item['label'] }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>
</nav>

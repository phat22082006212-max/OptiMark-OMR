@php
    $user = auth()->user();

    $isAdmin = $user?->roles?->contains('name', 'admin') ?? false;
    $isTeacher = $user?->roles?->contains('name', 'teacher') ?? false;
    $isStudent = $user?->roles?->contains('name', 'student') ?? false;
    $can = fn(?string $permission = null) => $permission === null || ($user?->hasPermission($permission) ?? false);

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
                    [
                        'label' => 'Thùng rác',
                        'icon' => 'delete',
                        'url' => route('admin.trash.index'),
                        'active' => request()->routeIs('admin.trash.*'),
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
                    [
                        'label' => 'Thùng rác',
                        'icon' => 'delete',
                        'url' => route('teacher.trash.index'),
                        'active' => request()->routeIs('teacher.trash.*'),
                        'permission' => 'exam.delete',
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

    $sidebarGroups = collect($sidebarGroups)
        ->map(function (array $group) use ($can) {
            $group['items'] = collect($group['items'] ?? [])
                ->filter(fn(array $item) => $can($item['permission'] ?? null))
                ->values()
                ->all();

            return $group;
        })
        ->filter(fn(array $group) => count($group['items'] ?? []) > 0)
        ->values()
        ->all();

    $roleLabel =
        $user?->roles?->pluck('display_name')->first() ?? ($user?->roles?->pluck('name')->first() ?? 'Tài khoản');

    $brandIcon = $isAdmin ? 'admin_panel_settings' : ($isStudent ? 'school' : 'fact_check');
    $brandTitle = $isAdmin ? $displayAppName . ' Admin' : ($isStudent ? $displayAppName . ' Student' : $displayAppName);
    $brandSubtitle = $displaySchoolName;

    $teacherPasswordUrl =
        $isTeacher && Route::has('teacher.profile.password.edit') ? route('teacher.profile.password.edit') : null;

    $teacherPasswordActive = request()->routeIs('teacher.profile.password.*');

    $profileUrl = null;

    if ($isStudent && Route::has('student.profile')) {
        $profileUrl = route('student.profile');
    }

    $profileActive = $isStudent ? request()->routeIs('student.profile') : request()->routeIs('profile.*');

    $accountUrl = $teacherPasswordUrl ?: ($profileUrl ?: route('dashboard'));

    if ($isAdmin) {
        $mobilePrimaryItems = collect([
            [
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'url' => route('admin.dashboard'),
                'active' => request()->routeIs('admin.dashboard'),
            ],
            [
                'label' => 'Người dùng',
                'icon' => 'manage_accounts',
                'url' => route('admin.users.index'),
                'active' => request()->routeIs('admin.users.*'),
                'permission' => 'user.manage',
            ],
            [
                'label' => 'Kho SV',
                'icon' => 'groups',
                'url' => route('admin.students.index'),
                'active' => request()->routeIs('admin.students.*'),
                'permission' => 'school_students.view',
            ],
            [
                'label' => 'Nhật ký',
                'icon' => 'history',
                'url' => route('admin.logs.index'),
                'active' => request()->routeIs('admin.logs.*'),
                'permission' => 'system.log.view',
            ],
        ])
            ->filter(fn(array $item) => $can($item['permission'] ?? null))
            ->values()
            ->all();

        $mobileMoreItems = collect([
            [
                'label' => 'Phân quyền',
                'icon' => 'admin_panel_settings',
                'url' => route('admin.permissions.index'),
                'active' => request()->routeIs('admin.permissions.*'),
                'permission' => 'permission.manage',
            ],
            [
                'label' => 'Học phần',
                'icon' => 'menu_book',
                'url' => route('admin.subjects.index'),
                'active' => request()->routeIs('admin.subjects.*'),
            ],
            Route::has('admin.settings.index')
                ? [
                    'label' => 'Cấu hình',
                    'icon' => 'settings',
                    'url' => route('admin.settings.index'),
                    'active' => request()->routeIs('admin.settings.*'),
                ]
                : null,
            Route::has('admin.trash.index')
                ? [
                    'label' => 'Thùng rác',
                    'icon' => 'delete',
                    'url' => route('admin.trash.index'),
                    'active' => request()->routeIs('admin.trash.*'),
                ]
                : null,
            $profileUrl
                ? [
                    'label' => 'Hồ sơ',
                    'icon' => 'person',
                    'url' => $profileUrl,
                    'active' => $profileActive,
                ]
                : null,
        ])
            ->filter()
            ->filter(fn(array $item) => $can($item['permission'] ?? null))
            ->values()
            ->all();
    } elseif ($isTeacher) {
        $mobilePrimaryItems = collect([
            [
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'url' => route('teacher.dashboard'),
                'active' => request()->routeIs('teacher.dashboard'),
            ],
            [
                'label' => 'Kỳ thi',
                'icon' => 'description',
                'url' => route('teacher.exams.index'),
                'active' => request()->routeIs('teacher.exams.*') || request()->routeIs('teacher.exam-codes.*'),
                'permission' => 'exam.view',
            ],
            [
                'label' => 'Chấm bài',
                'icon' => 'fact_check',
                'url' => route('teacher.grading.index'),
                'active' => request()->routeIs('teacher.grading.*'),
                'permission' => 'submission.upload',
            ],
            [
                'label' => 'Kết quả',
                'icon' => 'analytics',
                'url' => route('teacher.results.index'),
                'active' => request()->routeIs('teacher.results.*'),
                'permission' => 'result.view',
            ],
        ])
            ->filter(fn(array $item) => $can($item['permission'] ?? null))
            ->values()
            ->all();

        $mobileMoreItems = collect([
            [
                'label' => 'Trợ lý AI',
                'icon' => 'smart_toy',
                'url' => route('teacher.assistant.index'),
                'active' => request()->routeIs('teacher.assistant.*'),
            ],
            Route::has('teacher.trash.index')
                ? [
                    'label' => 'Thùng rác',
                    'icon' => 'delete',
                    'url' => route('teacher.trash.index'),
                    'active' => request()->routeIs('teacher.trash.*'),
                    'permission' => 'exam.delete',
                ]
                : null,
            $teacherPasswordUrl
                ? [
                    'label' => 'Đổi mật khẩu',
                    'icon' => 'lock_reset',
                    'url' => $teacherPasswordUrl,
                    'active' => $teacherPasswordActive,
                ]
                : null,
        ])
            ->filter()
            ->filter(fn(array $item) => $can($item['permission'] ?? null))
            ->values()
            ->all();
    } elseif ($isStudent) {
        $mobilePrimaryItems = collect([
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
            $profileUrl
                ? [
                    'label' => 'Hồ sơ',
                    'icon' => 'person',
                    'url' => $profileUrl,
                    'active' => $profileActive,
                ]
                : null,
        ])
            ->filter()
            ->filter(fn(array $item) => $can($item['permission'] ?? null))
            ->values()
            ->all();

        $mobileMoreItems = [];
    } else {
        $mobilePrimaryItems = [
            [
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'url' => route('dashboard'),
                'active' => request()->routeIs('dashboard'),
            ],
        ];

        $mobileMoreItems = [];
    }

    $mobileHasMore = count($mobileMoreItems) > 0;
@endphp

<header id="mobile-top-bar"
    class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 px-3 py-2 shadow-sm backdrop-blur dark:border-slate-800 dark:bg-slate-950/95 xl:hidden">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shadow-sm">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $brandTitle }}" class="h-5 w-5 object-contain"
                    style="filter: brightness(0) invert(1);" />
            </div>

            <div class="min-w-0">
                <div class="truncate text-[12px] font-extrabold leading-4 text-slate-900 dark:text-slate-100">
                    {{ $brandTitle }}
                </div>
                <div class="truncate text-[9px] font-semibold text-slate-500 dark:text-slate-400">
                    {{ $brandSubtitle }}
                </div>
            </div>
        </a>

        <div class="relative">
            <button id="btn-mobile-account-menu" type="button"
                class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-left transition hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800">
                <div
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-sky-600 text-[10px] font-extrabold text-white">
                    {{ strtoupper(mb_substr($user->name ?? 'U', 0, 1)) }}
                </div>

                <div class="hidden min-w-0 sm:block">
                    <div class="max-w-[130px] truncate text-[10px] font-bold text-slate-800 dark:text-slate-100">
                        {{ $user->name ?? 'Người dùng' }}
                    </div>
                    <div class="max-w-[130px] truncate text-[8px] text-slate-500 dark:text-slate-400">
                        {{ $roleLabel }}
                    </div>
                </div>

                <span id="mobile-account-chevron" class="inline-flex text-slate-400">
                    <i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>
                </span>
            </button>

            <div id="mobile-account-menu"
                class="absolute right-0 top-[calc(100%+0.5rem)] z-[80] hidden w-[220px] rounded-lg border border-slate-200 bg-white p-1 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-2 py-2 dark:border-slate-800">
                    <div class="truncate text-[10px] font-bold text-slate-800 dark:text-slate-100">
                        {{ $user->name ?? 'Người dùng' }}
                    </div>
                    <div class="truncate text-[8px] text-slate-500 dark:text-slate-400">
                        {{ $roleLabel }}
                    </div>
                </div>

                @if (!$isTeacher && $profileUrl)
                    <a href="{{ $profileUrl }}"
                        class="mt-1 flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium transition
                {{ $profileActive
                    ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                    : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">
                        <x-icon name="person" class="text-[14px]" />
                        Hồ sơ cá nhân
                    </a>
                @endif

                @if ($teacherPasswordUrl)
                    <a href="{{ $teacherPasswordUrl }}"
                        class="mt-1 flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium transition
                {{ $teacherPasswordActive
                    ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                    : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">
                        <x-icon name="lock_reset" class="text-[14px]" />
                        Đổi mật khẩu
                    </a>
                @endif

                <button id="btn-mobile-theme-toggle" type="button"
                    class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left text-[10px] font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                    <span id="mobile-theme-icon" class="inline-flex"><i data-lucide="moon"
                            class="h-3.5 w-3.5"></i></span>
                    <span id="mobile-theme-label">Giao diện tối</span>
                </button>

                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                    <x-icon name="dashboard" class="text-[14px]" />
                    Về dashboard
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium text-red-700 hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-950/40">
                        <x-icon name="logout" class="text-[14px]" />
                        Đăng xuất
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

<aside id="app-sidebar"
    class="fixed inset-y-0 left-0 z-40 hidden w-[210px] flex-col rounded-r-[40px] bg-gradient-to-b from-[#0298e0] via-[#0285c7] to-[#075985] text-white transition-all duration-300 dark:from-slate-900 dark:via-slate-900 dark:to-slate-950 xl:flex border-none">

    <button id="btn-sidebar-collapse" type="button"
        class="sidebar-toggle-tab z-50 hidden items-center justify-center xl:flex" title="Thu gọn / mở rộng menu">
        <x-icon name="chevron_left" class="text-[11px] transition-transform duration-300" />
    </button>

    <div class="sidebar-header px-5 py-6 flex flex-col gap-0.5 transition-all duration-300">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 justify-center xl:justify-start">
            <img src="{{ asset('images/logo.png') }}" alt="{{ $brandTitle }}"
                class="h-10 w-10 shrink-0 object-contain" style="filter: brightness(0) invert(1);" />
            <span class="sidebar-label flex min-w-0 flex-col">
                <span
                    class="font-extrabold text-white text-[14px] leading-tight tracking-tight whitespace-nowrap">{{ $brandTitle }}</span>
                <span
                    class="text-[8px] font-semibold tracking-[0.18em] text-indigo-100/80 dark:text-slate-400 whitespace-nowrap">{{ $brandSubtitle }}</span>
            </span>
        </a>
    </div>

    <nav class="flex-1 flex flex-col py-2 overflow-y-auto w-full items-center xl:items-stretch overflow-x-hidden">
        @foreach ($sidebarGroups as $group)
            <div
                class="sidebar-label px-6 mb-1 mt-3 text-[9px] font-bold uppercase tracking-widest text-indigo-100/70 dark:text-slate-500 whitespace-nowrap">
                {{ $group['title'] }}
            </div>
            @foreach ($group['items'] as $item)
                <a href="{{ $item['url'] }}"
                    class="sidebar-item group relative flex items-center ml-4 pl-4 pr-3 py-2.5 rounded-l-full transition-all duration-200
                          {{ $item['active']
                              ? 'is-active bg-[#f2f6fa] text-indigo-700 font-bold dark:bg-slate-950 dark:text-sky-400'
                              : 'text-indigo-100/80 hover:text-white dark:text-slate-300 dark:hover:text-white hover:bg-white/10 dark:hover:bg-slate-800/50' }}">

                    <x-icon :name="$item['icon']" class="shrink-0 text-[18px] {{ $item['active'] ? 'fill-icon' : '' }}" />
                    <span
                        class="sidebar-label ml-3 text-[12px] tracking-wide z-10 whitespace-nowrap">{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>

    @php
        $isSettingsActive =
            request()->routeIs('admin.settings.*') ||
            request()->routeIs('profile.*') ||
            request()->routeIs('teacher.profile.*') ||
            request()->routeIs('student.profile');
    @endphp

    <div
        class="sidebar-footer group relative flex w-full flex-col items-center gap-1 pt-3 pb-6 transition-all duration-300 xl:items-stretch">
        <button id="btn-account-menu" type="button"
            class="sidebar-item relative flex items-center ml-4 pl-4 pr-3 py-2.5 rounded-l-full transition-all duration-200 {{ $isSettingsActive ?? false ? 'is-active bg-[#f2f6fa] text-indigo-700 font-bold dark:bg-slate-950 dark:text-sky-400' : 'text-indigo-100/80 hover:text-white dark:text-slate-300 dark:hover:text-white hover:bg-white/10 dark:hover:bg-slate-800/50' }}">
            <x-icon name="settings" class="shrink-0 text-[18px] {{ $isSettingsActive ?? false ? 'fill-icon' : '' }}" />
            <span class="sidebar-label ml-3 text-[12px] tracking-wide z-10 whitespace-nowrap">Cài đặt</span>
        </button>

        <div id="account-menu"
            class="absolute bottom-[calc(100%-1rem)] left-2 right-2 z-50 rounded-lg border border-slate-200 bg-white p-1 shadow-xl transition-all duration-200 dark:border-slate-700 dark:bg-slate-900 invisible opacity-0 translate-y-2 pointer-events-none group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 group-hover:pointer-events-auto">

            <div class="absolute -bottom-4 left-0 right-0 h-4 bg-transparent"></div>

            <div class="border-b border-slate-100 px-2 py-2 dark:border-slate-800">
                <div class="truncate text-[10px] font-bold text-slate-800 dark:text-slate-100">
                    {{ $user->name ?? 'Người dùng' }}
                </div>
                <div class="truncate text-[8px] text-slate-500 dark:text-slate-400">
                    {{ $roleLabel ?? 'Quản trị viên' }}
                </div>
            </div>

            @if (!($isTeacher ?? false) && ($profileUrl ?? false))
                <a href="{{ $profileUrl }}"
                    class="mt-1 flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                    <x-icon name="person" class="text-[14px]" />
                    Hồ sơ cá nhân
                </a>
            @endif

            @if ($teacherPasswordUrl ?? false)
                <a href="{{ $teacherPasswordUrl }}"
                    class="mt-1 flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium transition {{ $teacherPasswordActive ?? false ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">
                    <x-icon name="lock_reset" class="text-[14px]" />
                    Đổi mật khẩu
                </a>
            @endif

            <a href="{{ route('dashboard') }}"
                class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                <x-icon name="dashboard" class="text-[14px]" />
                Về dashboard
            </a>

            @if (($isAdmin ?? false) && Route::has('admin.settings.index'))
                <a href="{{ route('admin.settings.index') }}"
                    class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium transition {{ request()->routeIs('admin.settings.*') ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' }}">
                    <x-icon name="settings" class="text-[14px]" />
                    Cấu hình hệ thống
                </a>
            @endif

            <button id="btn-theme-toggle" type="button"
                class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800 transition">
                <span id="theme-icon" class="inline-flex"><i data-lucide="moon" class="h-3.5 w-3.5"></i></span>
                <span class="whitespace-nowrap">Đổi giao diện</span>
            </button>

            <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-[10px] font-medium text-red-700 hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-950/40 transition">
                    <x-icon name="logout" class="text-[14px]" />
                    Đăng xuất
                </button>
            </form>
        </div>
    </div>
</aside>

<nav id="mobile-bottom-nav"
    class="pointer-events-none fixed inset-x-0 bottom-0 z-50 px-4 pb-[max(env(safe-area-inset-bottom),0px)] xl:hidden">

    @if ($mobileHasMore)
        <div id="mobile-more-panel"
            class="pointer-events-auto absolute left-1/2 hidden -translate-x-1/2 rounded-[28px] border border-slate-200 bg-white/98 px-2 py-2 shadow-[0_18px_40px_rgba(15,23,42,0.18)] backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/96"
            style="bottom: calc(100% + 12px); max-width: calc(100vw - 32px);">
            <div class="flex w-max max-w-full items-center justify-center gap-1.5 overflow-x-auto">
                @foreach ($mobileMoreItems as $item)
                    <a href="{{ $item['url'] }}"
                        class="flex min-w-[72px] shrink-0 flex-col items-center justify-center gap-1 rounded-[18px] px-2.5 py-2 text-center transition
                {{ $item['active']
                    ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <x-icon :name="$item['icon']" class="text-[17px]" />
                        <span class="max-w-[68px] truncate text-[8px] font-bold uppercase tracking-wide">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div
        class="pointer-events-auto mx-auto mb-3 flex h-[62px] max-w-[390px] items-center justify-around rounded-[32px] border border-white/10 bg-slate-950/96 px-1 shadow-[0_16px_45px_rgba(15,23,42,0.22)] backdrop-blur-2xl dark:border-slate-800/80 dark:bg-slate-950/95">

        @foreach ($mobileHasMore ? array_slice($mobilePrimaryItems, 0, 2) : $mobilePrimaryItems as $item)
            <a href="{{ $item['url'] }}"
                class="mobile-dock-item {{ $item['active'] ? 'is-active' : '' }} relative flex h-full flex-1 flex-col items-center justify-end gap-0.5 pb-2 text-center">

                @if ($item['active'])
                    <span
                        class="absolute -top-4 flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-sky-500 to-sky-600 text-white shadow-[0_12px_24px_rgba(2,132,199,0.42)] ring-[5px] ring-slate-100 dark:ring-slate-950">
                        <x-icon :name="$item['icon']" class="text-[20px]" />
                    </span>

                    <span
                        class="mt-7 max-w-[58px] truncate text-[8px] font-extrabold uppercase tracking-wide text-sky-700 dark:text-sky-300">
                        {{ $item['label'] }}
                    </span>
                @else
                    <span
                        class="mobile-dock-icon flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                        <x-icon :name="$item['icon']" class="text-[19px]" />
                    </span>

                    <span class="max-w-[58px] truncate text-[7px] font-bold uppercase tracking-wide text-slate-400">
                        {{ $item['label'] }}
                    </span>
                @endif
            </a>
        @endforeach

        @if ($mobileHasMore)
            <button id="mobile-more-toggle" type="button" aria-expanded="false"
                class="relative flex h-full flex-1 flex-col items-center justify-end gap-0.5 pb-2 text-center">
                <span id="mobile-more-circle"
                    class="mobile-dock-icon flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                    <span id="mobile-more-icon" class="inline-flex">
                        <i data-lucide="layout-grid" class="h-5 w-5"></i>
                    </span>
                </span>

                <span id="mobile-more-label"
                    class="max-w-[58px] truncate text-[7px] font-bold uppercase tracking-wide text-slate-400">
                    Menu
                </span>
            </button>
        @endif

        @if ($mobileHasMore)
            @foreach (array_slice($mobilePrimaryItems, 2) as $item)
                <a href="{{ $item['url'] }}"
                    class="mobile-dock-item {{ $item['active'] ? 'is-active' : '' }} relative flex h-full flex-1 flex-col items-center justify-end gap-0.5 pb-2 text-center">

                    @if ($item['active'])
                        <span
                            class="absolute -top-4 flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-sky-500 to-sky-600 text-white shadow-[0_12px_24px_rgba(2,132,199,0.42)] ring-[5px] ring-slate-100 dark:ring-slate-950">
                            <x-icon :name="$item['icon']" class="text-[20px]" />
                        </span>

                        <span
                            class="mt-7 max-w-[58px] truncate text-[8px] font-extrabold uppercase tracking-wide text-sky-700 dark:text-sky-300">
                            {{ $item['label'] }}
                        </span>
                    @else
                        <span
                            class="mobile-dock-icon flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                            <x-icon :name="$item['icon']" class="text-[19px]" />
                        </span>

                        <span
                            class="max-w-[58px] truncate text-[7px] font-bold uppercase tracking-wide text-slate-400">
                            {{ $item['label'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        @endif
    </div>
</nav>

@if ($mobileHasMore)
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.getElementById('mobile-more-toggle');
            const panel = document.getElementById('mobile-more-panel');
            const icon = document.getElementById('mobile-more-icon');
            const circle = document.getElementById('mobile-more-circle');
            const label = document.getElementById('mobile-more-label');

            if (!toggle || !panel || !icon || !circle || !label) {
                return;
            }

            const closedCircleClass =
                'mobile-dock-icon flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-100';
            const openCircleClass =
                'absolute -top-4 flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-sky-500 to-sky-600 text-white shadow-[0_12px_24px_rgba(2,132,199,0.42)] ring-[5px] ring-slate-100 transition dark:ring-slate-950';

            const closedLabelClass =
                'max-w-[58px] truncate text-[7px] font-bold uppercase tracking-wide text-slate-400';
            const openLabelClass =
                'mt-7 max-w-[58px] truncate text-[8px] font-extrabold uppercase tracking-wide text-sky-700 dark:text-sky-300';

            const setOpen = function(isOpen) {
                panel.classList.toggle('hidden', !isOpen);
                circle.className = isOpen ? openCircleClass : closedCircleClass;
                label.className = isOpen ? openLabelClass : closedLabelClass;
                icon.innerHTML = isOpen ?
                    '<i data-lucide="x" class="h-5 w-5"></i>' :
                    '<i data-lucide="layout-grid" class="h-5 w-5"></i>';
                if (window.renderIcons) window.renderIcons();
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            };

            setOpen(false);

            toggle.addEventListener('click', function(event) {
                event.stopPropagation();
                setOpen(panel.classList.contains('hidden'));
            });

            panel.addEventListener('click', function(event) {
                event.stopPropagation();
            });

            document.addEventListener('click', function() {
                setOpen(false);
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });
        });
    </script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const mobileAccountButton = document.getElementById('btn-mobile-account-menu');
        const mobileAccountMenu = document.getElementById('mobile-account-menu');
        const mobileAccountChevron = document.getElementById('mobile-account-chevron');

        const mobileThemeButton = document.getElementById('btn-mobile-theme-toggle');
        const mobileThemeIcon = document.getElementById('mobile-theme-icon');
        const mobileThemeLabel = document.getElementById('mobile-theme-label');

        const updateMobileThemeText = function() {
            const isDark = document.documentElement.classList.contains('dark');

            if (mobileThemeIcon) {
                mobileThemeIcon.innerHTML = isDark ?
                    '<i data-lucide="sun" class="h-3.5 w-3.5"></i>' :
                    '<i data-lucide="moon" class="h-3.5 w-3.5"></i>';
                if (window.renderIcons) window.renderIcons();
            }

            if (mobileThemeLabel) {
                mobileThemeLabel.textContent = isDark ? 'Giao diện sáng' : 'Giao diện tối';
            }
        };

        updateMobileThemeText();

        if (mobileAccountButton && mobileAccountMenu) {
            mobileAccountButton.addEventListener('click', function(event) {
                event.stopPropagation();

                mobileAccountMenu.classList.toggle('hidden');

                if (mobileAccountChevron) {
                    mobileAccountChevron.innerHTML = mobileAccountMenu.classList.contains('hidden') ?
                        '<i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>' :
                        '<i data-lucide="chevron-up" class="h-3.5 w-3.5"></i>';
                    if (window.renderIcons) window.renderIcons();
                }
            });

            mobileAccountMenu.addEventListener('click', function(event) {
                event.stopPropagation();
            });

            document.addEventListener('click', function() {
                if (!mobileAccountMenu.classList.contains('hidden')) {
                    mobileAccountMenu.classList.add('hidden');

                    if (mobileAccountChevron) {
                        mobileAccountChevron.innerHTML =
                            '<i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>';
                        if (window.renderIcons) window.renderIcons();
                    }
                }
            });
        }

        if (mobileThemeButton) {
            mobileThemeButton.addEventListener('click', function() {
                const isDark = document.documentElement.classList.toggle('dark');

                localStorage.setItem('optimark-theme', isDark ? 'dark' : 'light');

                const desktopThemeIcon = document.getElementById('theme-icon');

                if (desktopThemeIcon) {
                    desktopThemeIcon.innerHTML = isDark ?
                        '<i data-lucide="sun" class="h-3.5 w-3.5"></i>' :
                        '<i data-lucide="moon" class="h-3.5 w-3.5"></i>';
                }

                updateMobileThemeText();
            });
        }
    });
</script>

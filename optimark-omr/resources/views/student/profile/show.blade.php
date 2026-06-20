@extends('layouts.app')

@section('page_title', 'Hồ sơ sinh viên')

@section('content')
    <div class="space-y-4 pb-20 xl:pb-0">
        <x-breadcrumb :items="[
            [
                'label' => 'Student Dashboard',
                'url' => route('student.dashboard'),
                'icon' => 'school',
            ],
            [
                'label' => 'Hồ sơ cá nhân',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-blue-100 opacity-70 blur-2xl dark:bg-blue-900/40"></div>

                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[26px]">person</span>
                        </div>

                        <div class="min-w-0">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                    <span class="material-symbols-outlined text-[14px]">badge</span>
                                    Student Profile
                                </span>

                                <span
                                    class="inline-flex items-center rounded-[2px] border px-2 py-1 text-[10px] font-bold
                                    {{ $user->status === 'active'
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                        : 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300' }}">
                                    {{ $user->status === 'active' ? 'Đang hoạt động' : 'Tạm khóa' }}
                                </span>
                            </div>

                            <h1 class="truncate text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                                Hồ sơ cá nhân
                            </h1>

                            <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                Xem thông tin sinh viên được liên kết từ Kho sinh viên, đổi mật khẩu và đăng xuất tài khoản.
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('student.results.index') }}" class="app-btn-primary">
                            <span class="material-symbols-outlined text-[15px]">analytics</span>
                            Kết quả
                        </a>

                        <a href="{{ route('student.dashboard') }}" class="app-btn-secondary">
                            <span class="material-symbols-outlined text-[15px]">dashboard</span>
                            Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div
                class="rounded-[2px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if (!$schoolStudent)
            <section
                class="rounded-[2px] border border-amber-200 bg-amber-50 p-4 text-[12px] leading-6 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="flex items-start gap-2">
                    <span class="material-symbols-outlined mt-0.5 text-[18px]">warning</span>
                    <div>
                        <div class="font-bold">Tài khoản chưa liên kết với Kho sinh viên</div>
                        <div class="mt-0.5 text-[11px]">
                            Bạn vẫn có thể đổi mật khẩu, nhưng cần liên hệ quản trị viên để liên kết hồ sơ sinh viên.
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
            <div class="space-y-4">
                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                account_circle
                            </span>
                            Thông tin tài khoản
                        </h2>
                    </div>

                    <div class="app-card-body">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div
                                class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Họ tên tài khoản
                                </div>
                                <div class="mt-1 truncate text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                    {{ $user->name ?: '--' }}
                                </div>
                            </div>

                            <div
                                class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Email
                                </div>
                                <div class="mt-1 truncate text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                    {{ $user->email ?: '--' }}
                                </div>
                            </div>

                            <div
                                class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Tên đăng nhập / MSSV
                                </div>
                                <div class="mt-1 font-mono text-[13px] font-extrabold text-blue-700 dark:text-blue-300">
                                    {{ $schoolStudent?->student_code ?: $user->username ?? '--' }}
                                </div>
                            </div>

                            <div
                                class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Trạng thái tài khoản
                                </div>
                                <div class="mt-1">
                                    <span
                                        class="inline-flex rounded-[2px] border px-2 py-1 text-[10px] font-bold
                                        {{ $user->status === 'active'
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                            : 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300' }}">
                                        {{ $user->status === 'active' ? 'Đang hoạt động' : 'Tạm khóa' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                school
                            </span>
                            Thông tin sinh viên
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Dữ liệu được lấy từ Kho sinh viên, sinh viên không tự chỉnh sửa trực tiếp tại đây.
                        </p>
                    </div>

                    <div class="app-card-body">
                        @if ($schoolStudent)
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">MSSV
                                    </div>
                                    <div class="mt-1 font-mono text-[14px] font-extrabold text-blue-700 dark:text-blue-300">
                                        {{ $schoolStudent->student_code ?: '--' }}
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Họ tên
                                    </div>
                                    <div
                                        class="mt-1 truncate text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                        {{ $schoolStudent->full_name ?: '--' }}
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Lớp
                                    </div>
                                    <div
                                        class="mt-1 truncate text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                        {{ $schoolStudent->class_code ?: $schoolStudent->class_name ?: '--' }}
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Tên lớp
                                    </div>
                                    <div class="mt-1 line-clamp-2 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                        {{ $schoolStudent->class_name ?: '--' }}
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Trạng
                                        thái sinh viên</div>
                                    <div class="mt-1">
                                        <span
                                            class="inline-flex rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            {{ $schoolStudent->student_status ?: 'Đang học' }}
                                        </span>
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Ngày
                                        import</div>
                                    <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                        {{ optional($schoolStudent->imported_at)->format('d/m/Y H:i') ?: '--' }}
                                    </div>
                                </div>
                            </div>
                        @else
                            <div
                                class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                                <div
                                    class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                    <span class="material-symbols-outlined text-[24px]">person_off</span>
                                </div>

                                <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                    Chưa có hồ sơ sinh viên liên kết
                                </div>

                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    Quản trị viên cần liên kết tài khoản này với dữ liệu trong Kho sinh viên.
                                </p>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <aside class="space-y-4">
                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                lock_reset
                            </span>
                            Đổi mật khẩu
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Mật khẩu mới tối thiểu 8 ký tự.
                        </p>
                    </div>

                    <div class="app-card-body">
                        <form method="POST" action="{{ route('student.profile.password') }}" class="space-y-3">
                            @csrf
                            @method('PUT')

                            <div>
                                <label for="current_password"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Mật khẩu hiện tại
                                </label>

                                <input id="current_password" name="current_password" type="password"
                                    class="app-input @error('current_password') border-red-400 @enderror"
                                    autocomplete="current-password">

                                @error('current_password')
                                    <p class="mt-1 text-[10px] font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Mật khẩu mới
                                </label>

                                <input id="password" name="password" type="password"
                                    class="app-input @error('password') border-red-400 @enderror"
                                    autocomplete="new-password">

                                @error('password')
                                    <p class="mt-1 text-[10px] font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Xác nhận mật khẩu mới
                                </label>

                                <input id="password_confirmation" name="password_confirmation" type="password"
                                    class="app-input" autocomplete="new-password">
                            </div>

                            <button type="submit" class="app-btn-primary w-full">
                                <span class="material-symbols-outlined text-[15px]">save</span>
                                Đổi mật khẩu
                            </button>
                        </form>
                    </div>
                </section>

                <section class="app-card p-4 ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-red-700 dark:text-red-300">
                            logout
                        </span>
                        Phiên đăng nhập
                    </h2>

                    <p class="mt-2 text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                        Đăng xuất khỏi tài khoản sinh viên trên thiết bị hiện tại.
                    </p>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf

                        <button type="submit"
                            class="inline-flex h-9 w-full items-center justify-center gap-1 rounded-[2px] border border-red-300 bg-white px-3 text-[11px] font-semibold text-red-700 transition hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300 dark:hover:bg-red-950/40">
                            <span class="material-symbols-outlined text-[15px]">logout</span>
                            Đăng xuất
                        </button>
                    </form>
                </section>

                <section class="app-card p-4 ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-amber-700 dark:text-amber-300">
                            info
                        </span>
                        Lưu ý
                    </h2>

                    <div class="mt-3 space-y-2 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                        <div class="rounded-[2px] bg-slate-50 p-3 dark:bg-slate-950">
                            Không chia sẻ mật khẩu tài khoản với người khác.
                        </div>

                        <div class="rounded-[2px] bg-slate-50 p-3 dark:bg-slate-950">
                            Nếu thông tin sinh viên bị sai, hãy liên hệ quản trị viên hoặc giảng viên phụ trách.
                        </div>

                        <div class="rounded-[2px] bg-slate-50 p-3 dark:bg-slate-950">
                            Kết quả chỉ hiển thị sau khi giảng viên công bố điểm.
                        </div>
                    </div>
                </section>
            </aside>
        </section>
    </div>
@endsection

@extends('layouts.app')

@section('page_title', 'Đổi mật khẩu')

@section('content')
    <div class="space-y-4 pb-20 xl:pb-0">
        <x-breadcrumb :items="[
            [
                'label' => 'Teacher Dashboard',
                'url' => route('teacher.dashboard'),
                'icon' => 'dashboard',
            ],
            [
                'label' => 'Đổi mật khẩu',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                            <x-icon name="lock_reset" class="text-[26px]" />
                        </div>

                        <div class="min-w-0">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                    <x-icon name="verified_user" class="text-[14px]" />
                                    Teacher Account
                                </span>
                            </div>

                            <h1 class="truncate text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                                Đổi mật khẩu
                            </h1>

                            <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                Cập nhật mật khẩu tài khoản giảng viên. Mật khẩu mới tối thiểu 8 ký tự và phải khác mật khẩu
                                hiện tại.
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('teacher.dashboard') }}" class="app-btn-secondary">
                            <x-icon name="dashboard" class="text-[15px]" />
                            Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        <x-icon name="key" class="text-[17px] text-sky-700 dark:text-sky-300" />
                        Thông tin mật khẩu
                    </h2>
                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                        Hệ thống không hiển thị hoặc ghi log mật khẩu thô.
                    </p>
                </div>

                <div class="app-card-body">
                    <form method="POST" action="{{ route('teacher.profile.password.update') }}" class="space-y-4">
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

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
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
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                                Sau khi đổi thành công, cờ bắt buộc đổi mật khẩu sẽ được tắt.
                            </p>

                            <button type="submit" class="app-btn-primary justify-center">
                                <x-icon name="save" class="text-[15px]" />
                                Lưu mật khẩu
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <aside class="space-y-4">
                <section class="app-card p-4 ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        <x-icon name="info" class="text-[17px] text-amber-700 dark:text-amber-300" />
                        Lưu ý
                    </h2>

                    <div class="mt-3 space-y-2 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                        <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950">
                            Không chia sẻ mật khẩu tài khoản với người khác.
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950">
                            Mật khẩu mới không được trùng mật khẩu hiện tại.
                        </div>
                    </div>
                </section>
            </aside>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notify = function(title, message, type) {
                if (typeof window.showToast === 'function') {
                    window.showToast(title, message, type, 3500);
                }
            };

            @if (session('success'))
                notify('Thành công', @json(session('success')), 'success');
            @endif

            @if (session('warning'))
                notify('Cần đổi mật khẩu', @json(session('warning')), 'warning');
            @elseif ($user?->must_change_password)
                notify(
                    'Cần đổi mật khẩu',
                    'Tài khoản cần đổi mật khẩu tạm thời trước khi tiếp tục sử dụng hệ thống.',
                    'warning'
                );
            @endif
        });
    </script>
@endsection

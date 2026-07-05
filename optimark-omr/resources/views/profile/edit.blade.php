@extends('layouts.app')

@section('page_title', 'Hồ sơ cá nhân')

@section('content')
    @php
        $user = auth()->user();
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard',
                'url' => route('dashboard'),
                'icon' => 'home',
            ],
            [
                'label' => 'Hồ sơ cá nhân',
            ],
        ]" />

        <section class="app-card ui-reveal">
            <div class="px-4 py-3">
                <h1 class="text-[20px] font-extrabold text-slate-900 dark:text-slate-100">Hồ sơ cá nhân</h1>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Quản lý thông tin tài khoản, mật khẩu và xóa tài khoản.
                </p>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <x-icon name="person" class="text-[17px] text-sky-700 dark:text-sky-300" />
                    Thông tin hồ sơ
                </h2>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Cập nhật họ tên và địa chỉ email của tài khoản.
                </p>
            </div>

            <div class="app-card-body">
                <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                    @csrf
                </form>

                <form method="post" action="{{ route('profile.update') }}" class="max-w-xl space-y-4">
                    @csrf
                    @method('patch')

                    <div>
                        <label for="name" class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Họ tên
                        </label>
                        <input id="name" name="name" type="text" class="app-input"
                            value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <label for="email" class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Email
                        </label>
                        <input id="email" name="email" type="email" class="app-input"
                            value="{{ old('email', $user->email) }}" required autocomplete="username">
                        <x-input-error class="mt-2" :messages="$errors->get('email')" />

                        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                            <p class="mt-2 text-[11px] text-slate-600 dark:text-slate-300">
                                Địa chỉ email của bạn chưa được xác minh.
                                <button form="send-verification"
                                    class="font-bold text-sky-700 underline underline-offset-2 dark:text-sky-300">
                                    Bấm vào đây để gửi lại email xác minh.
                                </button>
                            </p>

                            @if (session('status') === 'verification-link-sent')
                                <p class="mt-2 text-[11px] font-bold text-emerald-600 dark:text-emerald-300">
                                    Một liên kết xác minh mới đã được gửi tới email của bạn.
                                </p>
                            @endif
                        @endif
                    </div>

                    <div class="flex items-center gap-3 pt-1">
                        <button type="submit" class="app-btn-primary">
                            <x-icon name="save" class="text-[15px]" />
                            Lưu
                        </button>

                        @if (session('status') === 'profile-updated')
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-300">Đã lưu.</span>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <x-icon name="lock" class="text-[17px] text-sky-700 dark:text-sky-300" />
                    Đổi mật khẩu
                </h2>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Đảm bảo tài khoản của bạn dùng mật khẩu đủ dài và ngẫu nhiên để an toàn.
                </p>
            </div>

            <div class="app-card-body">
                <form method="post" action="{{ route('password.update') }}" class="max-w-xl space-y-4">
                    @csrf
                    @method('put')

                    <div>
                        <label for="update_password_current_password"
                            class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Mật khẩu hiện tại
                        </label>
                        <input id="update_password_current_password" name="current_password" type="password"
                            class="app-input" autocomplete="current-password">
                        <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                    </div>

                    <div>
                        <label for="update_password_password"
                            class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Mật khẩu mới
                        </label>
                        <input id="update_password_password" name="password" type="password" class="app-input"
                            autocomplete="new-password">
                        <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                    </div>

                    <div>
                        <label for="update_password_password_confirmation"
                            class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Xác nhận mật khẩu
                        </label>
                        <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                            class="app-input" autocomplete="new-password">
                        <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
                    </div>

                    <div class="flex items-center gap-3 pt-1">
                        <button type="submit" class="app-btn-primary">
                            <x-icon name="save" class="text-[15px]" />
                            Lưu
                        </button>

                        @if (session('status') === 'password-updated')
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-300">Đã lưu.</span>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card border-red-200 ui-reveal dark:border-red-900">
            <div class="app-card-header border-red-200 dark:border-red-900">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-red-700 dark:text-red-300">
                    <x-icon name="delete" class="text-[17px]" />
                    Xóa tài khoản
                </h2>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Sau khi tài khoản bị xóa, toàn bộ dữ liệu và tài nguyên sẽ bị xóa vĩnh viễn. Trước khi xóa, vui lòng
                    tải về những dữ liệu bạn muốn giữ lại.
                </p>
            </div>

            <div class="app-card-body">
                <form id="delete-account-form" method="post" action="{{ route('profile.destroy') }}"
                    class="max-w-xl space-y-3">
                    @csrf
                    @method('delete')

                    <div>
                        <label for="delete_password"
                            class="mb-1 block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Nhập mật khẩu để xác nhận
                        </label>
                        <input id="delete_password" name="password" type="password" class="app-input"
                            placeholder="Mật khẩu" autocomplete="current-password">
                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                    </div>

                    <button type="button" id="btn-delete-account"
                        class="inline-flex h-9 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-[13px] font-semibold text-white shadow-sm transition hover:bg-red-700">
                        <x-icon name="delete" class="text-[15px]" />
                        Xóa tài khoản
                    </button>
                </form>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const deleteForm = document.getElementById('delete-account-form');
            const btnDelete = document.getElementById('btn-delete-account');

            if (btnDelete && deleteForm) {
                btnDelete.addEventListener('click', () => {
                    if (typeof window.openConfirmModal === 'function') {
                        window.openConfirmModal({
                            title: 'Xóa tài khoản',
                            message: 'Bạn có chắc chắn muốn xóa vĩnh viễn tài khoản? Hành động này không thể hoàn tác.',
                            confirmText: 'Xóa tài khoản',
                            cancelText: 'Hủy',
                            type: 'danger',
                            onConfirm: () => deleteForm.submit(),
                        });
                    } else {
                        deleteForm.submit();
                    }
                });
            }

            @if ($errors->userDeletion->isNotEmpty())
                document.getElementById('delete_password')?.focus();
            @endif
        });
    </script>
@endsection

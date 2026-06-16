<x-guest-layout>
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet">

    <div class="mb-5">
        <div class="mb-3 inline-flex h-9 w-9 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700">
            <span class="material-symbols-outlined text-[20px]">lock_reset</span>
        </div>

        <h1 class="text-[18px] font-extrabold text-slate-900">Đổi mật khẩu lần đầu</h1>
        <p class="mt-1 text-[12px] leading-5 text-slate-500">
            Tài khoản của bạn đang dùng mật khẩu tạm thời. Hãy đổi mật khẩu mới trước khi tiếp tục.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form id="force-change-password-form" method="POST" action="{{ route('password.force-change.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="current_password" :value="__('Mật khẩu tạm thời')" />
            <x-text-input
                id="current_password"
                class="mt-1 block w-full rounded-[2px]"
                type="password"
                name="current_password"
                required
                autocomplete="current-password"
                autofocus
            />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Mật khẩu mới')" />
            <x-text-input
                id="password"
                class="mt-1 block w-full rounded-[2px]"
                type="password"
                name="password"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Nhập lại mật khẩu mới')" />
            <x-text-input
                id="password_confirmation"
                class="mt-1 block w-full rounded-[2px]"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

    </form>

    <div class="mt-4 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[12px] font-semibold text-slate-700 transition hover:bg-slate-50">
                <span class="material-symbols-outlined text-[15px]">logout</span>
                Đăng xuất
            </button>
        </form>

        <button type="submit" form="force-change-password-form" class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-4 text-[12px] font-bold text-white transition hover:bg-blue-800">
            <span class="material-symbols-outlined text-[15px]">check</span>
            Cập nhật
        </button>
    </div>
</x-guest-layout>

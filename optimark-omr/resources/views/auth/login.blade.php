<x-guest-layout>
    @section('page_title', 'Đăng nhập')

    <div>
        <div class="mb-7">
            <div
                class="mb-4 inline-flex items-center gap-1.5 rounded-[2px] border border-cyan-200/45 bg-cyan-300/20 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.16em] text-cyan-50">
                <span class="material-symbols-outlined text-[14px]">verified_user</span>
                Secure Login
            </div>

            <h2 class="text-[28px] font-extrabold tracking-[-0.04em] text-slate-50">
                Đăng nhập hệ thống
            </h2>

            <p class="mt-2 text-[13px] leading-5 text-slate-200">
                Sử dụng email hoặc MSSV để truy cập tài khoản.
            </p>
        </div>

        <x-auth-session-status class="mb-4 text-slate-100" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="sr-only">Email hoặc MSSV</label>

                <div class="relative">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[19px] text-sky-200/85">
                        person
                    </span>

                    <input id="email" name="email" type="text" value="{{ old('email') }}" required autofocus
                        autocomplete="username" placeholder="Email hoặc MSSV"
                        class="h-[42px] w-full rounded-[2px] border border-white/20 bg-white/[0.11] pl-10 pr-3 text-[13px] font-semibold text-white outline-none transition placeholder:text-slate-300 focus:border-cyan-300 focus:bg-white/[0.16] focus:ring-4 focus:ring-cyan-300/20
                        @error('email') border-red-400/70 focus:border-red-400 focus:ring-red-400/10 @enderror">
                </div>

                @error('email')
                    <p class="mt-1.5 flex items-center gap-1 text-[11px] font-semibold text-red-300">
                        <span class="material-symbols-outlined text-[14px]">error</span>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="password" class="sr-only">Mật khẩu</label>

                <div class="relative">
                    <span
                        class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[19px] text-sky-200/85">
                        lock
                    </span>

                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        placeholder="Mật khẩu"
                        class="h-[42px] w-full rounded-[2px] border border-white/20 bg-white/[0.11] pl-10 pr-3 text-[13px] font-semibold text-white outline-none transition placeholder:text-slate-300 focus:border-cyan-300 focus:bg-white/[0.16] focus:ring-4 focus:ring-cyan-300/20
                        @error('password') border-red-400/70 focus:border-red-400 focus:ring-red-400/10 @enderror">
                </div>

                @error('password')
                    <p class="mt-1.5 flex items-center gap-1 text-[11px] font-semibold text-red-300">
                        <span class="material-symbols-outlined text-[14px]">error</span>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-3">
                <label for="remember_me"
                    class="inline-flex cursor-pointer items-center gap-2 text-[12px] font-semibold text-slate-300 transition hover:text-white">
                    <input id="remember_me" type="checkbox" name="remember"
                        class="h-4 w-4 rounded-[2px] border-white/30 bg-white/[0.14] text-cyan-500 focus:ring-cyan-400 focus:ring-offset-[#06152f]">
                    Ghi nhớ đăng nhập
                </label>

                @if (Route::has('password.request'))
                    <a class="text-[12px] font-bold text-cyan-200 transition hover:text-white hover:underline"
                        href="{{ route('password.request') }}">
                        Quên mật khẩu?
                    </a>
                @endif
            </div>

            <button type="submit"
                class="inline-flex h-[42px] w-full items-center justify-center gap-2 rounded-[2px] bg-cyan-500 px-4 text-[12px] font-extrabold uppercase tracking-wide text-white shadow-[0_12px_30px_rgba(34,211,238,.22)] transition hover:bg-cyan-400 focus:outline-none focus:ring-4 focus:ring-cyan-300/30 active:scale-[0.99]">
                <span class="material-symbols-outlined text-[17px]">login</span>
                Đăng nhập
            </button>
        </form>

        <div class="mt-7 border-t border-white/20 pt-5">
            <div class="flex flex-col gap-2 text-[12px] text-slate-300 sm:flex-row sm:items-center sm:justify-between">
                <p>
                    Cần hỗ trợ?
                    <span class="font-bold text-white">Liên hệ quản trị viên</span>
                </p>

                <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-300">
                    <span>Admin</span>
                    <span>•</span>
                    <span>Giảng viên</span>
                    <span>•</span>
                    <span>Sinh viên</span>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>

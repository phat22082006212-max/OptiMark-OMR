@extends('layouts.auth')

@section('content')
    <main class="min-h-screen flex flex-col md:flex-row">
        {{-- Phần Decor bên trái --}}
        <section class="hidden md:flex md:w-1/2 academic-gradient relative overflow-hidden flex-col justify-between p-16">
            <div class="absolute top-0 left-0 w-full h-full opacity-20">
                <div class="absolute -top-24 -left-24 w-96 h-96 bg-[#aec7f5] rounded-full blur-[120px]"></div>
                <div class="absolute bottom-12 right-12 w-64 h-64 bg-[#4788e4] rounded-full blur-[100px]"></div>
            </div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center shadow-lg">
                    <span class="material-symbols-outlined text-[#002045]"
                        style="font-variation-settings: 'FILL' 1;">menu_book</span>
                </div>
                <h1 class="font-['Manrope'] text-3xl font-extrabold tracking-tight text-white">OptiMark</h1>
            </div>

            <div class="relative z-10 max-w-lg">
                <span class="font-['Inter'] text-[#7089b3] text-[0.6875rem] uppercase tracking-widest mb-4 block">Hệ Thống
                    Quản Lý Học Thuật</span>
                <h2 class="font-['Manrope'] text-5xl font-extrabold text-white leading-tight mb-6 tracking-tighter">The
                    Academic Ledger.</h2>
                <p class="text-[#7089b3] text-lg leading-relaxed font-light opacity-90">
                    Trải nghiệm sự minh bạch và chuyên nghiệp trong từng con số. OptiMark cung cấp giải pháp lưu trữ và phân
                    tích dữ liệu học thuật chuẩn xác cho các tổ chức giáo dục hàng đầu.
                </p>
            </div>

            <div class="relative z-10 border-l border-[#7089b3]/20 pl-6 py-2">
                <p class="text-[#7089b3] italic text-sm mb-2">"Sự chính xác là linh hồn của tri thức."</p>
                <div class="flex items-center gap-4 mt-8 opacity-60">
                    <img class="h-8 w-auto grayscale invert"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuDMePGoo5CVUWN94u92ua5myutYBsDF8q9LB40zife0pwNWNJJL_zC7K87qkDTW-nRUrRhAOJtpv0EtqGfW8ae0KmLL3HlnyjbgWDy_OmlmW2yeS4GM0pRrDvy9IkttLRg_rpL9sYHulAyNkn6CeBjR0YW6HDOvSbztkPPB8LpmpGw1SMATRZAR0mRNpaH16H0emLYNidaZi6vJjTvmPyRQKdvJZAVnuMvwZ7xeU04jvnjpMQLN6GUaY1PXGvpb5oasPzBj2lxrAxxG" />
                </div>
            </div>

            <div class="absolute inset-0 z-0 opacity-10 mix-blend-overlay">
                <img class="w-full h-full object-cover"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuCUwmbGULh4GkvTllZQ8-cdKDwS_iubrcqrf1FaIF94wHmxGIz_ozzp-_s8hfB95cWoQl1mUEL61i_NTf5H-p45qHK6fzFzrO_DtFtpXrr3BOpN_BXvkTSshJ9ZRJUfYdXtFQWcwODx_Xz8qYQW3su1xq5unJv3yK5_ESbkznQRJk_NrDAAOiDhXOD4VMrK0Y2_ebpLJR1TvEQreQMdZ1sf9bw20d0EElLZU_wOiWR0NaLoFmCxMIRPx8Z8UeZC1nUDZiRnY534gds8" />
            </div>
        </section>

        {{-- Phần Form đăng nhập bên phải --}}
        <section class="flex-1 flex flex-col items-center justify-center p-8 bg-white md:bg-[#f8f9fa]">
            <div class="md:hidden flex items-center gap-2 mb-12">
                <span class="material-symbols-outlined text-[#002045] text-3xl">menu_book</span>
                <span class="font-['Manrope'] text-2xl font-bold text-[#002045]">OptiMark</span>
            </div>

            <div class="w-full max-w-md space-y-8">
                <div class="text-center md:text-left">
                    <h3 class="font-['Manrope'] text-3xl font-bold text-[#00091b] tracking-tight mb-2">Chào mừng trở lại
                    </h3>
                    <p class="text-[#44474e] text-sm">Vui lòng nhập thông tin để truy cập tài khoản của bạn.</p>
                </div>

                {{-- Form đã được tích hợp logic --}}
                <form action="{{ route('login.process') }}" method="POST" class="space-y-6">
                    @csrf

                    @if ($errors->any())
                        <div class="bg-[#ffdad6] text-[#93000a] p-3 rounded-xl text-sm font-semibold">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>- {{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="space-y-2">
                        <label
                            class="font-['Inter'] text-[0.6875rem] uppercase tracking-widest text-[#44474e] font-semibold"
                            for="email">Địa chỉ Email</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span
                                    class="material-symbols-outlined text-[#74777f] text-lg group-focus-within:text-[#00091b] transition-colors">mail</span>
                            </div>
                            <input
                                class="block w-full pl-11 pr-4 py-3.5 bg-white border-0 rounded-xl ring-1 ring-[#74777f]/10 focus:ring-2 focus:ring-[#002045] transition-all outline-none text-[#191c1d] placeholder:text-[#c4c6cf]"
                                id="email" name="email" value="{{ old('email') }}"
                                placeholder="name@university.edu.vn" required type="email" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <label
                                class="font-['Inter'] text-[0.6875rem] uppercase tracking-widest text-[#44474e] font-semibold"
                                for="password">Mật khẩu</label>
                            <a class="text-xs font-semibold text-[#466270] hover:text-[#00091b] transition-colors"
                                href="#">Quên
                                mật khẩu?</a>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span
                                    class="material-symbols-outlined text-[#74777f] text-lg group-focus-within:text-[#00091b] transition-colors">lock</span>
                            </div>
                            <input
                                class="block w-full pl-11 pr-12 py-3.5 bg-white border-0 rounded-xl ring-1 ring-[#74777f]/10 focus:ring-2 focus:ring-[#002045] transition-all outline-none text-[#191c1d]"
                                id="password" name="password" placeholder="••••••••" required type="password" />
                            <button
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-[#74777f] hover:text-[#00091b]"
                                type="button">
                                <span class="material-symbols-outlined text-lg">visibility</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center">
                        <div class="relative flex items-center">
                            <input
                                class="h-5 w-5 rounded-full border-[#c4c6cf] text-[#466270] focus:ring-[#c6e4f4] transition-all cursor-pointer"
                                id="remember" name="remember" type="checkbox" />
                            <label class="ml-3 text-sm text-[#44474e] cursor-pointer select-none" for="remember">Ghi nhớ
                                đăng
                                nhập</label>
                        </div>
                    </div>

                    <button
                        class="w-full py-4 px-6 academic-gradient text-white font-semibold rounded-xl shadow-lg transform active:scale-[0.98] transition-all duration-300 flex items-center justify-center gap-2"
                        type="submit">
                        <span>Đăng nhập</span>
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </button>
                </form>

                <div class="pt-6 text-center">
                    <p class="text-sm text-[#44474e]">
                        Bạn chưa có tài khoản?
                        <a class="font-bold text-[#00091b] hover:underline underline-offset-4 decoration-[#002045]/30 transition-all"
                            href="#">Liên hệ quản trị viên</a>
                    </p>
                </div>
            </div>

            <footer class="mt-auto pt-12">
                <div class="flex items-center justify-center gap-6">
                    <span class="font-['Inter'] text-[10px] uppercase tracking-[0.2em] text-[#c4c6cf]">© 2024
                        OptiMark</span>
                    <div class="h-1 w-1 bg-[#c4c6cf] rounded-full"></div>
                    <a class="font-['Inter'] text-[10px] uppercase tracking-[0.2em] text-[#c4c6cf] hover:text-[#191c1d] transition-colors"
                        href="#">Điều khoản</a>
                    <div class="h-1 w-1 bg-[#c4c6cf] rounded-full"></div>
                    <a class="font-['Inter'] text-[10px] uppercase tracking-[0.2em] text-[#c4c6cf] hover:text-[#191c1d] transition-colors"
                        href="#">Bảo mật</a>
                </div>
            </footer>
        </section>
    </main>

    <div class="fixed bottom-8 right-8 pointer-events-none opacity-40 md:opacity-100">
        <div class="glass-card p-4 rounded-2xl flex items-center gap-4 shadow-xl border border-white/20">
            <div class="w-10 h-10 rounded-full bg-[#c6e4f4] flex items-center justify-center">
                <span class="material-symbols-outlined text-[#4a6774] text-xl"
                    style="font-variation-settings: 'FILL' 1;">verified_user</span>
            </div>
            <div>
                <p class="text-[10px] font-['Inter'] uppercase tracking-widest text-[#44474e]">Bảo mật đa lớp</p>
                <p class="text-xs font-semibold text-[#00091b]">Dữ liệu được mã hóa 256-bit</p>
            </div>
        </div>
    </div>
@endsection

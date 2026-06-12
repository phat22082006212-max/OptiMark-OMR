<header
    class="bg-white/70 backdrop-blur-xl sticky top-0 z-30 shadow-sm shadow-slate-200/50 flex items-center justify-between px-8 py-4 w-full">
    <div class="flex items-center gap-4">
        <nav class="flex text-sm items-center gap-2">
            <a href="{{ route('exams.index') }}" class="font-bold text-primary hover:text-secondary transition-colors">
                Quản lý bài thi
            </a>
            <span class="material-symbols-outlined text-xs text-outline-variant">chevron_right</span>
            <span class="text-on-surface-variant font-bold">@yield('header_title', 'OptiMark')</span>
        </nav>
    </div>

    <div class="flex items-center gap-6">
        <div class="relative hidden lg:block">
            <input
                class="pl-10 pr-4 py-2 bg-slate-50/50 border-none rounded-sm text-sm w-64 focus:ring-1 focus:ring-primary transition-all"
                placeholder="Tìm kiếm dữ liệu..." type="text" />
            <span class="material-symbols-outlined absolute left-3 top-2 text-slate-400 text-lg">search</span>
        </div>
        <div class="flex items-center gap-3">
            <button
                class="w-10 h-10 rounded-sm flex items-center justify-center hover:bg-slate-100/50 transition-all relative">
                <span class="material-symbols-outlined text-slate-600">notifications</span>
                <span class="absolute top-2 right-2 w-2 h-2 bg-error rounded-sm border-2 border-white"></span>
            </button>
            <div class="h-8 w-px bg-slate-200 mx-1"></div>
            <div class="flex items-center gap-3 pl-2">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-slate-900 leading-none">Dr. Nguyễn Văn A</p>
                    <p class="text-[10px] text-slate-500 font-medium mt-1">Giảng viên Khoa CNTT</p>
                </div>
                <img class="w-9 h-9 rounded-sm object-cover ring-2 ring-slate-100"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuDwLgHZJEA1lZ2zWZUdsYT8w8Btk6MZ6JXM8cgy-vxeUo1g7K_Br7x75UjWcXeIxa64Nd4PUoFxsiMNoL8hlV5NNIiNb8eRFybsQ5YXB9uV8K__JKRq2NIq9pnjtrLrqXCqXmELr-9P9LcD-9hRvvxoBmYswersUowoVX8jYiEK3hm2rd8RoNO7PvuSBtARzdLIDhi79ELCMUc9vlweVrRhdVVksvlBWnGeUYuKaHqVNbju2rgWae-mHX756j7QscuolXHe1raMSuZa" />
            </div>
        </div>
    </div>
</header>

<header class="border-b border-slate-200 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
    <div class="flex h-14 items-center justify-between px-4 md:px-5">
        <div class="min-w-0">
            <div class="text-[9px] font-semibold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500">
                {{ $appDisplayName ?? 'OptiMark OMR' }}
            </div>
            <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">
                @yield('page_title', 'Dashboard')
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button id="btn-theme-toggle" type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-[2px] border border-slate-200 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                title="Đổi giao diện sáng/tối">
                <span id="theme-icon" class="material-symbols-outlined text-[17px]">dark_mode</span>
            </button>
        </div>
    </div>
</header>

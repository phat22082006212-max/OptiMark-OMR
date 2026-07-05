<header class="border-b border-slate-200 bg-slate-100/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
    <div class="flex h-16 items-center justify-between px-6 md:px-8">
        <div class="min-w-0 flex items-center gap-3">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-[0.15em] text-sky-600 dark:text-sky-400">
                    {{ $appDisplayName ?? 'OptiMark OMR' }}
                </div>
                <div class="truncate text-[16px] font-extrabold text-slate-800 dark:text-slate-100 mt-0.5">
                    @yield('page_title', 'Dashboard')
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button id="btn-theme-toggle" type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-sky-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-sky-400"
                title="Đổi giao diện sáng/tối">
                <span id="theme-icon" class="inline-flex"><i data-lucide="moon" class="h-[18px] w-[18px]"></i></span>
            </button>
        </div>
    </div>
</header>

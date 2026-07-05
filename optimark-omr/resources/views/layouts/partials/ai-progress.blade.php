<div id="ai-progress-overlay"
    class="fixed inset-0 z-[10000] hidden items-center justify-center bg-slate-900/60 px-4 backdrop-blur-sm">
    <div id="ai-progress-panel"
        class="w-full max-w-[400px] translate-y-2 overflow-hidden rounded-2xl border border-slate-200 bg-white opacity-0 shadow-2xl transition-all duration-200 dark:border-slate-800 dark:bg-slate-900">

        {{-- Tiêu đề --}}
        <div class="flex items-start gap-3 px-6 pt-6">
            <div id="ai-progress-icon-box"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950 dark:text-sky-300">
                <span id="ai-progress-icon" class="material-symbols-outlined text-[22px]">document_scanner</span>
            </div>
            <div class="min-w-0 flex-1">
                <h3 id="ai-progress-title" class="text-[15px] font-bold text-slate-900 dark:text-slate-100">
                    Đang xử lý AI
                </h3>
                <p id="ai-progress-subtitle" class="mt-0.5 text-[12px] leading-5 text-slate-500 dark:text-slate-400">
                    Vui lòng chờ trong giây lát...
                </p>
            </div>
        </div>

        {{-- Vòng tròn tiến trình % --}}
        <div class="flex flex-col items-center px-6 pb-2 pt-5">
            <div class="relative h-[140px] w-[140px]">
                <svg class="h-full w-full -rotate-90" viewBox="0 0 120 120">
                    <defs>
                        <linearGradient id="aiRingGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#38bdf8" />
                            <stop offset="100%" stop-color="#0284c7" />
                        </linearGradient>
                    </defs>
                    <circle class="ai-ring-track" cx="60" cy="60" r="52" fill="none" stroke-width="10" />
                    <circle id="ai-progress-ring" cx="60" cy="60" r="52" fill="none" stroke="url(#aiRingGrad)"
                        stroke-width="10" stroke-linecap="round"
                        style="stroke-dasharray: 326.726; stroke-dashoffset: 326.726; transition: stroke-dashoffset 0.35s ease;" />
                </svg>

                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span id="ai-progress-percent"
                        class="text-[30px] font-extrabold leading-none text-sky-600 dark:text-sky-300">0%</span>
                    <span class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                        Tiến trình
                    </span>
                </div>
            </div>

            <p id="ai-progress-status"
                class="mt-3 min-h-[20px] text-center text-[12px] font-medium text-slate-500 dark:text-slate-400">
                Đang khởi tạo...
            </p>
        </div>

        {{-- Nút đóng (chỉ hiện khi lỗi) --}}
        <div id="ai-progress-actions" class="hidden justify-end px-6 pb-5">
            <button type="button" id="ai-progress-close"
                class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-[12px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Đóng
            </button>
        </div>

        <div class="h-5"></div>
    </div>
</div>

<style>
    .ai-ring-track {
        stroke: #e2e8f0;
    }

    .dark .ai-ring-track {
        stroke: #1e293b;
    }
</style>

<div id="confirm-modal" class="fixed inset-0 z-[9998] hidden items-center justify-center bg-slate-900/50 px-4">
    <div id="confirm-modal-panel"
        class="w-full max-w-[420px] translate-y-2 rounded-[2px] border border-slate-200 bg-white opacity-0 shadow-xl transition-all duration-200 dark:border-slate-800 dark:bg-slate-900">

        <div class="flex items-start gap-3 border-b border-slate-200 p-4 dark:border-slate-800">
            <div id="confirm-modal-icon"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                <span class="material-symbols-outlined text-[20px]">help</span>
            </div>

            <div class="min-w-0 flex-1">
                <h3 id="confirm-modal-title" class="text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    Xác nhận
                </h3>
                <p id="confirm-modal-message" class="mt-1 text-[12px] leading-5 text-slate-600 dark:text-slate-300">
                    Bạn có chắc chắn muốn thực hiện thao tác này?
                </p>
            </div>

            <button type="button" id="confirm-modal-close"
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                <span class="material-symbols-outlined text-[17px]">close</span>
            </button>
        </div>

        <div class="flex justify-end gap-2 p-3">
            <button type="button" id="confirm-modal-cancel"
                class="inline-flex h-8 items-center justify-center rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Hủy
            </button>

            <button type="button" id="confirm-modal-confirm"
                class="inline-flex h-8 items-center justify-center rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white hover:bg-blue-800">
                Xác nhận
            </button>
        </div>
    </div>
</div>

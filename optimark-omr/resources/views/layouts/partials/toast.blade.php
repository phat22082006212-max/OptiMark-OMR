<div id="toast-container" class="fixed right-4 top-4 z-[9999] flex w-[320px] max-w-[calc(100vw-2rem)] flex-col gap-2">
</div>

<template id="toast-template">
    <div
        class="toast-item pointer-events-auto flex translate-x-4 items-start gap-3 rounded-[2px] border bg-white p-3 opacity-0 shadow-lg transition-all duration-200 dark:bg-slate-900">
        <div class="toast-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px]">
            <span class="material-symbols-outlined text-[18px]"></span>
        </div>

        <div class="min-w-0 flex-1">
            <div class="toast-title text-[12px] font-bold"></div>
            <div class="toast-message mt-0.5 text-[11px] leading-4"></div>
        </div>

        <button type="button"
            class="toast-close -mr-1 -mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>
</template>

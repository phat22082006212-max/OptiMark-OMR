<div id="global-confirm-modal"
    class="fixed inset-0 z-[200] hidden items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-sm shadow-2xl max-w-sm w-full overflow-hidden transform scale-95 transition-transform"
        id="confirm-modal-content">
        <div class="p-6 text-center">
            <div class="w-16 h-16 rounded-full bg-red-50 text-error flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-3xl">warning</span>
            </div>
            <h3 class="text-xl font-bold text-slate-900 mb-2">Xác nhận hành động</h3>
            <p id="confirm-message" class="text-sm text-on-surface-variant">Bạn có chắc chắn muốn thực hiện hành động này
                không?</p>
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-3">
            <button type="button" onclick="closeConfirmModal()"
                class="px-5 py-2 text-sm font-bold text-slate-600 hover:bg-slate-200 rounded-sm transition-colors border border-slate-300">
                Hủy bỏ
            </button>
            <button type="button" onclick="executeConfirmAction()"
                class="px-5 py-2 text-sm font-bold bg-error text-white rounded-sm shadow-md hover:bg-red-600 hover:shadow-lg transition-all flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">delete</span> Xác nhận
            </button>
        </div>
    </div>
</div>

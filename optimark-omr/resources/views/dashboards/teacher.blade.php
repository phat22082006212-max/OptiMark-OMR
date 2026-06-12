@extends('layouts.app')

@section('page_title', 'Dashboard')

@section('content')
    <div class="space-y-4">
        <div>
            <h1 class="text-[20px] font-bold text-slate-800 dark:text-slate-100">
                Dashboard Giảng viên
            </h1>
            <p class="text-[12px] text-slate-500 dark:text-slate-400">
                Khu vực quản lý kỳ thi, import dữ liệu, chấm bài và công bố điểm.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="app-card">
                <div class="app-card-body">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Kỳ thi</div>
                    <div class="mt-1 text-[22px] font-bold">0</div>
                </div>
            </div>

            <div class="app-card">
                <div class="app-card-body">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Bài chờ chấm</div>
                    <div class="mt-1 text-[22px] font-bold">0</div>
                </div>
            </div>

            <div class="app-card">
                <div class="app-card-body">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Đã chấm</div>
                    <div class="mt-1 text-[22px] font-bold">0</div>
                </div>
            </div>

            <div class="app-card">
                <div class="app-card-body">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Cảnh báo AI</div>
                    <div class="mt-1 text-[22px] font-bold">0</div>
                </div>
            </div>
        </div>

        <div class="app-card">
            <div class="app-card-header">
                <h2 class="text-[14px] font-semibold text-slate-800 dark:text-slate-100">
                    Chào mừng
                </h2>
            </div>
            <div class="app-card-body">
                <p class="text-[12px] text-slate-600 dark:text-slate-300">
                    Xin chào Giảng viên. Đây là khu vực quản lý kỳ thi và chấm bài của bạn.
                </p>
            </div>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="app-btn-primary"
                onclick="showToast('Thành công', 'Toast dùng chung đã hoạt động.', 'success')">
                <span class="material-symbols-outlined text-[15px]">check_circle</span>
                Test Toast
            </button>

            <button type="button" class="app-btn-secondary"
                onclick="openConfirmModal({
            title: 'Xác nhận thao tác',
            message: 'Bạn có chắc chắn muốn kiểm tra popup confirm không?',
            confirmText: 'Đồng ý',
            cancelText: 'Hủy',
            type: 'warning',
            onConfirm: () => showToast('Đã xác nhận', 'Bạn vừa bấm đồng ý.', 'warning')
        })">
                <span class="material-symbols-outlined text-[15px]">help</span>
                Test Confirm
            </button>

            <button type="button" class="app-btn-secondary"
                onclick="openConfirmModal({
            title: 'Xác nhận xóa',
            message: 'Dữ liệu sau khi xóa sẽ không thể khôi phục. Bạn có chắc chắn muốn tiếp tục?',
            confirmText: 'Xóa',
            cancelText: 'Hủy',
            type: 'danger',
            onConfirm: () => showToast('Đã xóa', 'Thao tác xóa giả lập thành công.', 'error')
        })">
                <span class="material-symbols-outlined text-[15px]">delete</span>
                Test Xóa
            </button>
        </div>
    </div>
@endsection

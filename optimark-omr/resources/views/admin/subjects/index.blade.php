@extends('layouts.app')

@section('page_title', 'Học phần KH03')

@section('content')
    @php
        $hasFilter = request()->filled('keyword') || request()->filled('department_code');
        $lastImportedAt = $summary['last_imported_at'] ?? null;
        $importErrors = session('import_errors', []);
        $importErrorCount = is_array($importErrors) ? count($importErrors) : 0;
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Admin Dashboard',
                'url' => route('admin.dashboard'),
                'icon' => 'admin_panel_settings',
            ],
            [
                'label' => 'Học phần KH03',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="px-4 py-4">
                <div class="flex flex-col gap-3 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">menu_book</span>
                                Subject Repository
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['kh03_subjects'] ?? 0) }} học phần KH03
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Kho học phần KH03
                        </h1>

                        <p class="mt-1 max-w-[820px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Import danh mục học phần từ XLSX, XLS hoặc CSV. Hệ thống tự tìm dòng tiêu đề, mapping theo tên
                            cột và chỉ lưu các dòng có
                            <span class="font-bold text-slate-700 dark:text-slate-200">Mã đơn vị = KH03</span>.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('admin.dashboard') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[15px]">dashboard</span>
                            Dashboard
                        </a>

                        <button type="button" data-scroll-target="subject-import-card"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[15px]">upload_file</span>
                            Import file
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tổng học phần
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['total_subjects'] ?? 0) }}
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">library_books</span>
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                            Học phần KH03
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format($summary['kh03_subjects'] ?? 0) }}
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-[22px]">verified</span>
                    </div>
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-amber-700 dark:text-amber-300">
                            Import gần nhất
                        </div>
                        <div class="mt-2 text-[15px] font-extrabold text-amber-700 dark:text-amber-300">
                            @if ($lastImportedAt)
                                {{ \Carbon\Carbon::parse($lastImportedAt)->format('d/m/Y H:i') }}
                            @else
                                Chưa có
                            @endif
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        <span class="material-symbols-outlined text-[22px]">schedule</span>
                    </div>
                </div>
            </div>
        </section>

        @if ($importErrorCount > 0)
            <section
                class="rounded-[2px] border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="mb-1 flex items-center gap-2 font-bold">
                    <span class="material-symbols-outlined text-[15px]">warning</span>
                    Có {{ $importErrorCount }} dòng bị bỏ qua
                </div>
                <div class="space-y-0.5">
                    @foreach (collect($importErrors)->take(5) as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </section>
        @endif

        <section id="subject-import-card" class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-2 xl:flex-row xl:items-center xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span
                                class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">upload_file</span>
                            Import học phần
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Cột hỗ trợ: Mã học phần, Tên học phần, Tên rút gọn, Đơn vị học trình hoặc Số tín chỉ, Mã bộ môn,
                            Tên bộ môn, Mã đơn vị, Tên đơn vị.
                        </p>
                    </div>

                    <span
                        class="inline-flex h-7 w-fit items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        XLSX / XLS / CSV
                    </span>
                </div>
            </div>

            <div class="app-card-body">
                <form id="subject-import-form" method="POST" action="{{ route('admin.subjects.store') }}"
                    enctype="multipart/form-data" class="space-y-3 js-loading-submit"
                    data-loading-title="Đang import học phần"
                    data-loading-message="Hệ thống đang đọc file, lọc Mã đơn vị KH03 và cập nhật kho học phần. Vui lòng chờ...">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1fr)_auto] xl:items-end">
                        <div>
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                File danh mục học phần
                            </label>
                            <input type="file" name="subject_file" accept=".xlsx,.xls,.csv" required
                                class="block h-10 w-full rounded-[2px] border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 file:mr-2 file:h-8 file:rounded-[2px] file:border-0 file:bg-slate-100 file:px-2 file:text-[10px] file:font-bold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:file:bg-slate-800 dark:file:text-slate-200">
                        </div>

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-4 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[15px]">upload</span>
                            Import KH03
                        </button>
                    </div>

                    <div
                        class="rounded-[2px] border border-blue-200 bg-blue-50 px-3 py-2 text-[10px] leading-5 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        Dòng có <span class="font-bold">Mã đơn vị</span> khác <span class="font-bold">KH03</span> sẽ bị bỏ
                        qua. Nếu Mã học phần đã tồn tại, hệ thống cập nhật dữ liệu mới và giữ một bản raw_data theo dòng
                        gốc.
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('admin.subjects.index') }}"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span
                                class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">table</span>
                            Danh sách học phần
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo mã học phần, tên học phần, tên rút gọn, đơn vị hoặc mã bộ môn.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-4 xl:max-w-[760px]">
                        <select name="department_code"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                            <option value="">Tất cả mã bộ môn</option>
                            @foreach ($departmentCodes as $departmentCode)
                                <option value="{{ $departmentCode }}" @selected(request('department_code') === $departmentCode)>
                                    {{ $departmentCode }}
                                </option>
                            @endforeach
                        </select>

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="Mã, tên học phần..."
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900 md:col-span-1">

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-2 text-[10px] font-semibold text-white hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[14px]">search</span>
                            Lọc
                        </button>

                        <a href="{{ route('admin.subjects.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            Xóa lọc
                        </a>
                    </div>
                </form>

                {{-- Tạm ẩn khi demo để tránh xóa toàn bộ học phần KH03.
                @if (($summary['total_subjects'] ?? 0) > 0)
                    <form id="clear-subjects-form" method="POST" action="{{ route('admin.subjects.clear') }}" class="mt-3">
                        @csrf
                        @method('DELETE')

                        <button type="button" data-confirm-form="clear-subjects-form"
                            data-confirm-title="Xóa toàn bộ học phần?"
                            data-confirm-message="Thao tác này sẽ xóa toàn bộ học phần KH03 đang lưu trong kho."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-red-300 bg-white px-3 text-[10px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            Xóa toàn bộ
                        </button>
                    </form>
                @endif
                --}}
            </div>

            <div class="app-card-body overflow-hidden">
                @if ($subjects->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1080px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[12%]">
                                <col class="w-[24%]">
                                <col class="w-[14%]">
                                <col class="w-[7%]">
                                <col class="w-[12%]">
                                <col class="w-[17%]">
                                <col class="w-[8%]">
                                <col class="w-[6%]">
                            </colgroup>

                            <thead
                                class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">Mã học phần</th>
                                    <th class="px-2 py-2">Tên học phần</th>
                                    <th class="px-2 py-2">Tên rút gọn</th>
                                    <th class="px-2 py-2">TC</th>
                                    <th class="px-2 py-2">Mã bộ môn</th>
                                    <th class="px-2 py-2">Đơn vị</th>
                                    <th class="px-2 py-2">Import</th>
                                    <th class="px-2 py-2 text-right">Xóa</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($subjects as $subject)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono font-extrabold text-slate-900 dark:text-slate-100"
                                                title="{{ $subject->subject_code }}">
                                                {{ $subject->subject_code }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="line-clamp-2 font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $subject->subject_name }}">
                                                {{ $subject->subject_name }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                            <div class="truncate" title="{{ $subject->short_name }}">
                                                {{ $subject->short_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                                {{ $subject->credit_count ?: '--' }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="font-mono font-bold text-slate-700 dark:text-slate-200">
                                                {{ $subject->department_code ?: '--' }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400"
                                                title="{{ $subject->department_name }}">
                                                {{ $subject->department_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="font-mono font-bold text-emerald-700 dark:text-emerald-300">
                                                {{ $subject->unit_code ?: '--' }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400"
                                                title="{{ $subject->unit_name }}">
                                                {{ $subject->unit_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                            <div>{{ optional($subject->imported_at)->format('d/m/Y') ?: '--' }}</div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-400"
                                                title="{{ $subject->importer->name ?? '' }}">
                                                {{ $subject->importer->name ?? '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 text-right align-top">
                                            <form id="delete-subject-{{ $subject->id }}" method="POST"
                                                action="{{ route('admin.subjects.destroy', $subject) }}">
                                                @csrf
                                                @method('DELETE')

                                                <button type="button"
                                                    data-confirm-form="delete-subject-{{ $subject->id }}"
                                                    data-confirm-title="Xóa học phần?"
                                                    data-confirm-message="Học phần {{ $subject->subject_code }} - {{ $subject->subject_name }} sẽ bị xóa khỏi kho."
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                                    title="Xóa học phần">
                                                    <span class="material-symbols-outlined text-[14px]">delete</span>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $subjects->links() }}
                    </div>
                @else
                    <div
                        class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <span class="material-symbols-outlined text-[24px]">menu_book</span>
                        </div>
                        <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            Chưa có học phần KH03
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Hãy import file danh mục học phần để tạo kho dữ liệu.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div id="subjects-loading-modal"
        class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[380px] rounded-[2px] border border-slate-200 bg-white p-5 text-center shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div
                class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                <span class="material-symbols-outlined animate-spin text-[25px]">progress_activity</span>
            </div>
            <div id="subjects-loading-title" class="mt-3 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                Đang xử lý
            </div>
            <p id="subjects-loading-message" class="mt-1 text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                Vui lòng chờ trong giây lát...
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-scroll-target]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById(button.dataset.scrollTarget)?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start',
                    });
                });
            });

            const loadingModal = document.getElementById('subjects-loading-modal');
            const loadingTitle = document.getElementById('subjects-loading-title');
            const loadingMessage = document.getElementById('subjects-loading-message');

            document.querySelectorAll('.js-loading-submit').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }

                    form.dataset.submitting = '1';
                    loadingTitle.textContent = form.dataset.loadingTitle || 'Đang xử lý';
                    loadingMessage.textContent = form.dataset.loadingMessage ||
                        'Vui lòng chờ trong giây lát...';
                    loadingModal.classList.remove('hidden');
                    loadingModal.classList.add('flex');
                    document.body.classList.add('overflow-hidden');

                    form.querySelectorAll('button[type="submit"]').forEach((button) => {
                        button.disabled = true;
                        button.classList.add('opacity-70', 'cursor-not-allowed');
                    });
                });
            });

            document.querySelectorAll('[data-confirm-form]').forEach((button) => {
                button.addEventListener('click', () => {
                    const form = document.getElementById(button.dataset.confirmForm);

                    if (!form || typeof openConfirmModal !== 'function') {
                        return;
                    }

                    openConfirmModal({
                        title: button.dataset.confirmTitle || 'Xác nhận thao tác',
                        message: button.dataset.confirmMessage ||
                            'Bạn có chắc muốn thực hiện thao tác này?',
                        confirmText: 'Xóa',
                        cancelText: 'Hủy',
                        type: 'danger',
                        onConfirm: () => form.submit(),
                    });
                });
            });
        });
    </script>
@endsection

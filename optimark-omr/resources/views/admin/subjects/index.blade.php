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
                                class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                <x-icon name="menu_book" class="text-[14px]" />
                                Subject Repository
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['kh03_subjects'] ?? 0) }} học phần KH03
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Kho học phần KH03
                        </h1>

                        <p class="mt-1 max-w-[820px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Import danh mục học phần từ XLSX, XLS hoặc CSV. Hệ thống tự tìm dòng tiêu đề, mapping theo tên
                            cột và lưu
                            <span class="font-bold text-slate-700 dark:text-slate-200">toàn bộ học phần của mọi đơn vị</span>.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('admin.dashboard') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="dashboard" class="text-[15px]" />
                            Dashboard
                        </a>

                        <button type="button" data-open-add-subject
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-300 bg-white px-3 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                            <x-icon name="add_circle" class="text-[15px]" />
                            Thêm thủ công
                        </button>

                        <a href="{{ route('admin.trash.index') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="delete" class="text-[15px]" />
                            Thùng rác
                        </a>

                        <button type="button" data-scroll-target="subject-import-card"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white transition hover:bg-sky-700">
                            <x-icon name="upload_file" class="text-[15px]" />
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
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        <x-icon name="library_books" class="text-[22px]" />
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
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <x-icon name="verified" class="text-[22px]" />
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
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        <x-icon name="schedule" class="text-[22px]" />
                    </div>
                </div>
            </div>
        </section>

        @if ($importErrorCount > 0)
            <section
                class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="mb-1 flex items-center gap-2 font-bold">
                    <x-icon name="warning" class="text-[15px]" />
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
                            <x-icon name="upload_file" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Import học phần
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Cột hỗ trợ: Mã học phần, Tên học phần, Tên rút gọn, Đơn vị học trình hoặc Số tín chỉ, Mã bộ môn,
                            Tên bộ môn, Mã đơn vị, Tên đơn vị.
                        </p>
                    </div>

                    <span
                        class="inline-flex h-7 w-fit items-center rounded-lg border border-slate-200 bg-slate-50 px-2 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        XLSX / XLS / CSV
                    </span>
                </div>
            </div>

            <div class="app-card-body">
                <form id="subject-import-form" method="POST" action="{{ route('admin.subjects.store') }}"
                    enctype="multipart/form-data" class="space-y-3 js-loading-submit"
                    data-loading-title="Đang import học phần"
                    data-loading-message="Hệ thống đang đọc file và cập nhật kho học phần. Vui lòng chờ...">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1fr)_auto] xl:items-end">
                        <div>
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                File danh mục học phần
                            </label>
                            <input type="file" name="subject_file" accept=".xlsx,.xls,.csv" required
                                class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 file:mr-2 file:h-8 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2 file:text-[10px] file:font-bold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:file:bg-slate-800 dark:file:text-slate-200">
                        </div>

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-sky-600 px-4 text-[11px] font-semibold text-white transition hover:bg-sky-700">
                            <x-icon name="upload" class="text-[15px]" />
                            Import học phần
                        </button>
                    </div>

                    <div
                        class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[10px] leading-5 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        Hệ thống import <span class="font-bold">toàn bộ học phần của mọi đơn vị</span> trong file. Nếu Mã
                        học phần đã tồn tại, hệ thống cập nhật dữ liệu mới và giữ một bản raw_data theo dòng gốc.
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('admin.subjects.index') }}" data-auto-filter="subjects-filter"
                    data-results-target="#subjects-results"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="table" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Danh sách học phần
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo mã học phần, tên học phần, tên rút gọn, đơn vị hoặc mã bộ môn.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-4 xl:max-w-[760px]">
                        <select name="department_code"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                            <option value="">Tất cả mã bộ môn</option>
                            @foreach ($departmentCodes as $departmentCode)
                                <option value="{{ $departmentCode }}" @selected(request('department_code') === $departmentCode)>
                                    {{ $departmentCode }}
                                </option>
                            @endforeach
                        </select>

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="Mã, tên học phần..."
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900 md:col-span-1">

                        <a href="{{ route('admin.subjects.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="close" class="text-[14px]" />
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
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-red-300 bg-white px-3 text-[10px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <x-icon name="delete" class="text-[14px]" />
                            Xóa toàn bộ
                        </button>
                    </form>
                @endif
                --}}
            </div>

            <div id="subjects-results" class="app-card-body overflow-hidden">
                <div data-bulk-bar="subjects"
                    class="mb-3 hidden items-center justify-between gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 dark:border-sky-900 dark:bg-sky-950/40">
                    <span class="text-[12px] font-bold text-sky-800 dark:text-sky-200">
                        Đã chọn <span data-bulk-count="subjects">0</span> học phần
                    </span>
                    <form data-bulk-form="subjects" method="POST" action="{{ route('admin.subjects.bulk-destroy') }}">
                        @csrf
                        <span data-bulk-inputs="subjects"></span>
                        <button type="button" data-bulk-submit="subjects"
                            data-confirm-title="Xóa các học phần đã chọn?"
                            data-confirm-message="Sẽ chuyển {n} học phần vào thùng rác (có thể khôi phục)."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-red-600 px-3 text-[11px] font-semibold text-white hover:bg-red-700">
                            <x-icon name="delete" class="text-[14px]" />
                            Xóa đã chọn
                        </button>
                    </form>
                </div>

                @if ($subjects->count() > 0)
                    <div class="hidden max-h-[70vh] overflow-auto rounded-lg border border-slate-100 md:block dark:border-slate-800">
                        <table class="w-full min-w-[820px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[4%]">
                                <col class="w-[14%]">
                                <col class="w-[30%]">
                                <col class="w-[6%] hidden md:table-column">
                                <col class="w-[28%] hidden md:table-column">
                                <col class="w-[12%] hidden md:table-column">
                                <col class="w-[6%]">
                            </colgroup>

                            <thead
                                class="sticky top-0 z-10 bg-slate-50 text-[9px] uppercase text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)] dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">
                                        <input type="checkbox" data-bulk-all="subjects"
                                            class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                    </th>
                                    <th class="px-2 py-2">Mã học phần</th>
                                    <th class="px-2 py-2">Tên học phần</th>
                                    <th class="col-secondary px-2 py-2">TC</th>
                                    <th class="col-secondary px-2 py-2">Bộ môn / Đơn vị</th>
                                    <th class="col-secondary px-2 py-2">Import</th>
                                    <th class="px-2 py-2 text-right">Xóa</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($subjects as $subject)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top">
                                            <input type="checkbox" data-bulk-item="subjects" value="{{ $subject->id }}"
                                                class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                        </td>
                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono font-extrabold text-slate-900 dark:text-slate-100"
                                                title="{{ $subject->subject_code }}">
                                                {{ $subject->subject_code }}
                                            </div>
                                            <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400"
                                                title="{{ $subject->short_name }}">
                                                {{ $subject->short_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="line-clamp-2 font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $subject->subject_name }}">
                                                {{ $subject->subject_name }}
                                            </div>
                                        </td>

                                        <td class="col-secondary px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                                {{ $subject->credit_count ?: '--' }}
                                            </span>
                                        </td>

                                        <td class="col-secondary px-2 py-2 align-top">
                                            <div class="flex items-baseline gap-1.5">
                                                <span class="font-mono font-bold text-slate-700 dark:text-slate-200">{{ $subject->department_code ?: '--' }}</span>
                                                <span class="truncate text-[9px] text-slate-500 dark:text-slate-400"
                                                    title="{{ $subject->department_name }}">{{ $subject->department_name ?: '--' }}</span>
                                            </div>
                                            <div class="mt-0.5 flex items-baseline gap-1.5">
                                                <span class="font-mono font-bold text-emerald-700 dark:text-emerald-300">{{ $subject->unit_code ?: '--' }}</span>
                                                <span class="truncate text-[9px] text-slate-500 dark:text-slate-400"
                                                    title="{{ $subject->unit_name }}">{{ $subject->unit_name ?: '--' }}</span>
                                            </div>
                                        </td>

                                        <td class="col-secondary px-2 py-2 align-top text-slate-600 dark:text-slate-300">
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
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                                    title="Xóa học phần">
                                                    <x-icon name="delete" class="text-[14px]" />
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-2 md:hidden">
                        @foreach ($subjects as $subject)
                            <div
                                class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-start gap-2.5">
                                        <input type="checkbox" data-bulk-item="subjects" value="{{ $subject->id }}"
                                            class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                        <div class="min-w-0">
                                            <div class="font-mono text-[12px] font-extrabold text-sky-700 dark:text-sky-300">
                                                {{ $subject->subject_code }}
                                            </div>
                                            <div class="mt-0.5 text-[13px] font-bold leading-snug text-slate-900 dark:text-slate-100">
                                                {{ $subject->subject_name }}
                                            </div>
                                        </div>
                                    </div>

                                    <span
                                        class="inline-flex shrink-0 items-center rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                        {{ $subject->credit_count ?: '--' }} TC
                                    </span>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>Bộ môn:
                                        <b class="font-mono text-slate-700 dark:text-slate-200">{{ $subject->department_code ?: '--' }}</b>
                                    </span>
                                    <span>Đơn vị:
                                        <b class="font-mono text-emerald-700 dark:text-emerald-300">{{ $subject->unit_code ?: '--' }}</b>
                                    </span>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                    <span class="text-[10px] text-slate-400">
                                        Import {{ optional($subject->imported_at)->format('d/m/Y') ?: '--' }}
                                    </span>

                                    <form id="delete-subject-{{ $subject->id }}-m" method="POST"
                                        action="{{ route('admin.subjects.destroy', $subject) }}">
                                        @csrf
                                        @method('DELETE')

                                        <button type="button" data-confirm-form="delete-subject-{{ $subject->id }}-m"
                                            data-confirm-title="Xóa học phần?"
                                            data-confirm-message="Học phần {{ $subject->subject_code }} - {{ $subject->subject_name }} sẽ bị xóa khỏi kho."
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                            title="Xóa học phần">
                                            <x-icon name="delete" class="text-[15px]" />
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3">
                        {{ $subjects->links() }}
                    </div>
                @else
                    <div
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <x-icon name="menu_book" class="text-[24px]" />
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

    @php
        $addInputClass =
            'h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900';
        $addLabelClass = 'mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400';
    @endphp

    <div id="add-subject-modal" data-add-open="{{ $errors->any() && old('subject_code') !== null ? '1' : '0' }}"
        class="fixed inset-0 z-[95] hidden items-center justify-center bg-slate-950/50 px-4 py-6">
        <div
            class="max-h-[90vh] w-full max-w-[640px] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    <x-icon name="add_circle" class="text-[17px] text-sky-700 dark:text-sky-300" />
                    Thêm học phần thủ công
                </h3>
                <button type="button" data-close-add-subject
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <x-icon name="close" class="text-[17px]" />
                </button>
            </div>

            <form method="POST" action="{{ route('admin.subjects.add') }}">
                @csrf

                <div class="grid grid-cols-1 gap-3 px-4 py-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $addLabelClass }}">Mã học phần <span class="text-red-500">*</span></label>
                        <input name="subject_code" value="{{ old('subject_code') }}" required
                            class="{{ $addInputClass }} font-mono" placeholder="VD: 105001">
                        @error('subject_code')
                            <p class="mt-1 text-[10px] font-semibold text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $addLabelClass }}">Số tín chỉ</label>
                        <input type="number" min="0" max="255" name="credit_count" value="{{ old('credit_count') }}"
                            class="{{ $addInputClass }}" placeholder="VD: 3">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="{{ $addLabelClass }}">Tên học phần <span class="text-red-500">*</span></label>
                        <input name="subject_name" value="{{ old('subject_name') }}" required
                            class="{{ $addInputClass }}" placeholder="VD: Lập trình hướng đối tượng">
                        @error('subject_name')
                            <p class="mt-1 text-[10px] font-semibold text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="{{ $addLabelClass }}">Tên rút gọn</label>
                        <input name="short_name" value="{{ old('short_name') }}" class="{{ $addInputClass }}"
                            placeholder="VD: LTHDT">
                    </div>

                    <div>
                        <label class="{{ $addLabelClass }}">Mã bộ môn</label>
                        <input name="department_code" value="{{ old('department_code') }}"
                            class="{{ $addInputClass }} font-mono" placeholder="VD: BM01">
                    </div>

                    <div>
                        <label class="{{ $addLabelClass }}">Tên bộ môn</label>
                        <input name="department_name" value="{{ old('department_name') }}" class="{{ $addInputClass }}"
                            placeholder="VD: Công nghệ phần mềm">
                    </div>

                    <div>
                        <label class="{{ $addLabelClass }}">Mã đơn vị</label>
                        <input name="unit_code" value="{{ old('unit_code') }}" class="{{ $addInputClass }} font-mono"
                            placeholder="VD: KH03">
                    </div>

                    <div>
                        <label class="{{ $addLabelClass }}">Tên đơn vị</label>
                        <input name="unit_name" value="{{ old('unit_name') }}" class="{{ $addInputClass }}"
                            placeholder="VD: Khoa Công nghệ thông tin">
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">
                        Mã học phần phải là duy nhất trong kho.
                    </p>

                    <div class="flex shrink-0 gap-2">
                        <button type="button" data-close-add-subject
                            class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            Hủy
                        </button>

                        <button type="submit"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white hover:bg-sky-700">
                            <x-icon name="save" class="text-[14px]" />
                            Thêm vào kho
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="subjects-loading-modal"
        class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[380px] rounded-lg border border-slate-200 bg-white p-5 text-center shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div
                class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                <x-icon name="progress_activity" class="animate-spin text-[25px]" />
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

            const addSubjectModal = document.getElementById('add-subject-modal');

            const openAddSubjectModal = () => {
                if (!addSubjectModal) return;
                addSubjectModal.classList.remove('hidden');
                addSubjectModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                addSubjectModal.querySelector('input[name="subject_code"]')?.focus();
            };

            const closeAddSubjectModal = () => {
                if (!addSubjectModal) return;
                addSubjectModal.classList.add('hidden');
                addSubjectModal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            document.querySelectorAll('[data-open-add-subject]').forEach((button) => {
                button.addEventListener('click', openAddSubjectModal);
            });

            document.querySelectorAll('[data-close-add-subject]').forEach((button) => {
                button.addEventListener('click', closeAddSubjectModal);
            });

            addSubjectModal?.addEventListener('click', (event) => {
                if (event.target === addSubjectModal) {
                    closeAddSubjectModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeAddSubjectModal();
                }
            });

            if (addSubjectModal?.dataset.addOpen === '1') {
                openAddSubjectModal();
            }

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

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-confirm-form]');

                if (!button) {
                    return;
                }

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
    </script>
@endsection

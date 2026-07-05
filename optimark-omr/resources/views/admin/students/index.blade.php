@extends('layouts.app')

@section('page_title', 'Kho sinh viên')

@section('content')
    @php
        $hasFilter =
            request()->filled('keyword') || request()->filled('class_code') || request()->filled('student_status');

        $lastImportedAt = $summary['last_imported_at'] ?? null;
        $canImportStudents = auth()->user()?->hasPermission('school_students.import') ?? false;
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Admin Dashboard',
                'url' => route('admin.dashboard'),
                'icon' => 'admin_panel_settings',
            ],
            [
                'label' => 'Kho sinh viên',
            ],
        ]" />

        @php
            $importErrors = session('import_errors', []);
            $importErrorCount = is_array($importErrors) ? count($importErrors) : 0;

            $firstImportErrors = collect($importErrors)->take(3)->implode(' | ');

            $importErrorMessage =
                $importErrorCount > 0 ? "Có {$importErrorCount} dòng bị bỏ qua. {$firstImportErrors}" : '';

            $accountErrors = session('account_errors', []);
            $accountErrorCount = is_array($accountErrors) ? count($accountErrors) : 0;
        @endphp

        @if ($accountErrorCount > 0)
            <section
                class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="mb-1 flex items-center gap-2 font-bold">
                    <x-icon name="warning" class="text-[15px]" />
                    Có {{ $accountErrorCount }} tài khoản tạo lỗi
                </div>
                <div class="space-y-0.5">
                    @foreach (collect($accountErrors)->take(5) as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-emerald-100 opacity-60 blur-2xl dark:bg-emerald-900/40">
                </div>

                <div class="relative flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                <x-icon name="groups" class="text-[14px]" />
                                Student Repository
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['total_students'] ?? 0) }} sinh viên
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Kho sinh viên Công nghệ thông tin
                        </h1>

                        <p class="mt-1 max-w-[820px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Admin import dữ liệu vào Kho sinh viên toàn trường,
                            <span class="font-bold text-slate-700 dark:text-slate-200">mặc định lấy toàn bộ mọi khoa</span>
                            (có thể nhập từ khóa để lọc theo Ghi chú tên lớp nếu muốn). Khi chấm bài, hệ thống sẽ dùng MSSV
                            AI đọc được để ghép với kho sinh viên này, lấy STT, họ tên, ngày sinh và lớp cho bảng điểm.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('admin.dashboard') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="dashboard" class="text-[15px]" />
                            Dashboard
                        </a>

                        @if ($canImportStudents)
                            <button type="button" data-open-add-student
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-300 bg-white px-3 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                                <x-icon name="person_add" class="text-[15px]" />
                                Thêm thủ công
                            </button>
                        @endif

                        <a href="{{ route('admin.trash.index') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="delete" class="text-[15px]" />
                            Thùng rác
                        </a>

                        <button type="button" data-scroll-target="student-import-card"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white transition hover:bg-sky-700">
                            <x-icon name="upload_file" class="text-[15px]" />
                            Import Excel
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tổng sinh viên
                        </div>

                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['total_students'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        <x-icon name="groups" class="text-[22px]" />
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Dữ liệu sinh viên đã đưa vào kho.
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                            Còn học
                        </div>

                        <div class="mt-2 text-[26px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format($summary['active_students'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <x-icon name="verified" class="text-[22px]" />
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Sinh viên có tình trạng Còn học.
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-violet-700 dark:text-violet-300">
                            Số lớp
                        </div>

                        <div class="mt-2 text-[26px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($summary['class_count'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <x-icon name="class" class="text-[22px]" />
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Theo mã lớp trong Excel.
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

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Thời điểm cập nhật kho gần nhất.
                </div>
            </div>
        </section>

        @if ($canImportStudents)
        <section id="student-import-card" class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-2 xl:flex-row xl:items-center xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="upload_file" class="text-[17px] text-emerald-700 dark:text-emerald-300" />
                            Import kho sinh viên toàn trường
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Hệ thống sẽ tự dò dòng tiêu đề và lấy các cột: STT, Mã sinh viên, Họ lót, Tên, Ngày sinh,
                            Giới tính, Mã lớp, Ghi chú tên lớp, Năm vào, Khóa học, Tình trạng.
                        </p>
                    </div>

                    <span
                        class="inline-flex h-7 w-fit items-center rounded-lg border border-slate-200 bg-slate-50 px-2 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        XLSX / XLS / CSV
                    </span>
                </div>
            </div>

            <div class="app-card-body">
                <form id="school-student-import-form" method="POST" action="{{ route('admin.students.store') }}"
                    enctype="multipart/form-data" class="space-y-3 js-loading-submit"
                    data-loading-title="Đang import kho sinh viên"
                    data-loading-message="Hệ thống đang đọc file Excel và cập nhật kho sinh viên. Với file lớn (~15.000 dòng) quá trình có thể mất một chút thời gian, vui lòng chờ...">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-12">
                        <div class="xl:col-span-4">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                File danh sách sinh viên
                            </label>

                            <input type="file" name="student_file" accept=".xlsx,.xls,.csv" required
                                class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 file:mr-2 file:h-8 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2 file:text-[10px] file:font-bold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:file:bg-slate-800 dark:file:text-slate-200">
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Lọc theo ghi chú tên lớp (tùy chọn)
                            </label>

                            <input type="text" name="major_keyword"
                                value="{{ old('major_keyword') }}"
                                class="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
                                placeholder="Để trống = lấy tất cả các khoa">
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tùy chọn import
                            </label>

                            <div
                                class="flex h-10 items-center rounded-lg border border-slate-300 bg-slate-50 px-2 dark:border-slate-700 dark:bg-slate-950">
                                <label
                                    class="flex items-center gap-2 text-[10px] font-semibold text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" name="only_active" value="1"
                                        class="h-3.5 w-3.5 rounded-lg border-slate-300 text-sky-700 focus:ring-sky-500">
                                    Chỉ lấy sinh viên Còn học
                                </label>
                            </div>
                        </div>

                        {{-- Tạm ẩn khi demo để tránh xóa nhầm dữ liệu kho sinh viên.
                        <div class="xl:col-span-2">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ghi đè kho
                            </label>

                            <div
                                class="flex h-10 items-center rounded-lg border border-red-200 bg-red-50 px-2 dark:border-red-900 dark:bg-red-950/30">
                                <label
                                    class="flex items-center gap-2 text-[10px] font-semibold text-red-700 dark:text-red-300">
                                    <input type="checkbox" name="clear_existing" value="1"
                                        class="h-3.5 w-3.5 rounded-lg border-red-300 text-red-700 focus:ring-red-500">
                                    Xóa kho cũ
                                </label>
                            </div>
                        </div>
                        --}}
                    </div>

                    <div
                        class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[10px] leading-5 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                        <div class="font-extrabold">Gợi ý cấu trúc file Excel:</div>
                        <div>
                            Cần có cột <span class="font-bold">Mã sinh viên</span> và
                            <span class="font-bold">Ghi chú tên lớp</span>.
                            Mặc định hệ thống import <span class="font-bold">toàn bộ mọi khoa</span>; chỉ khi nhập từ khóa ở
                            ô "Lọc theo ghi chú tên lớp" thì mới lọc theo từ khóa đó.
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                            Nên kiểm tra kỹ file Excel trước khi import. Nếu cần làm mới toàn bộ kho, hãy thực hiện sau khi
                            đã sao lưu dữ liệu.
                        </div>

                        <button type="submit"
                            class="inline-flex h-9 items-center justify-center gap-1 rounded-lg bg-sky-600 px-4 text-[11px] font-semibold text-white transition hover:bg-sky-700">
                            <x-icon name="upload" class="text-[15px]" />
                            Import kho sinh viên
                        </button>
                    </div>
                </form>
            </div>
        </section>
        @endif

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('admin.students.index') }}" data-auto-filter="students-filter"
                    data-results-target="#students-results"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="table" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Danh sách sinh viên trong kho
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo MSSV, họ tên, mã lớp, ghi chú tên lớp hoặc tình trạng sinh viên.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-5 xl:max-w-[960px]">
                        <select name="class_code"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                            <option value="">Tất cả mã lớp</option>
                            @foreach ($classCodes as $classCode)
                                <option value="{{ $classCode }}" @selected(request('class_code') === $classCode)>
                                    {{ $classCode }}
                                </option>
                            @endforeach
                        </select>

                        <select name="student_status"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">
                            <option value="">Tất cả tình trạng</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(request('student_status') === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="MSSV, họ tên, lớp..."
                            class="h-10 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900">

                        <a href="{{ route('admin.students.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <x-icon name="close" class="text-[14px]" />
                            Xóa lọc
                        </a>
                    </div>
                </form>

                @if ($canImportStudents && ($summary['students_without_accounts'] ?? 0) > 0)
                    <form id="bulk-create-student-accounts-form" method="POST"
                        action="{{ route('admin.students.accounts.bulk') }}" class="mt-3">
                        @csrf

                        <button type="button" data-confirm-form="bulk-create-student-accounts-form"
                            data-confirm-title="Tạo tài khoản hàng loạt?"
                            data-confirm-message="Hệ thống sẽ tạo tài khoản cho {{ number_format($summary['students_without_accounts'] ?? 0) }} sinh viên chưa có tài khoản và gửi email đăng nhập. Nếu gửi mail lỗi, tài khoản vừa tạo sẽ được rollback."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-300 bg-white px-3 text-[10px] font-semibold text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                            <x-icon name="group_add" class="text-[14px]" />
                            Tạo tài khoản hàng loạt
                        </button>
                    </form>
                @endif

                {{-- Tạm ẩn khi demo để tránh xóa toàn bộ kho sinh viên.
                @if (($summary['total_students'] ?? 0) > 0)
                    <form id="clear-students-form" method="POST" action="{{ route('admin.students.clear') }}"
                        class="mt-3">
                        @csrf
                        @method('DELETE')

                        <button type="button" data-confirm-form="clear-students-form"
                            data-confirm-title="Xóa toàn bộ kho sinh viên?"
                            data-confirm-message="Thao tác này sẽ xóa toàn bộ sinh viên đang lưu trong kho. Dữ liệu bài chấm vẫn được giữ nguyên, nhưng hệ thống sẽ không còn dữ liệu sinh viên để ghép bảng điểm cho đến khi import lại."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-red-300 bg-white px-3 text-[10px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <x-icon name="delete" class="text-[14px]" />
                            Xóa toàn bộ kho sinh viên
                        </button>
                    </form>
                @endif
                --}}
            </div>

            <div id="students-results" class="app-card-body overflow-hidden">
                @if ($canImportStudents)
                    <div data-bulk-bar="students"
                        class="mb-3 hidden items-center justify-between gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 dark:border-sky-900 dark:bg-sky-950/40">
                        <span class="text-[12px] font-bold text-sky-800 dark:text-sky-200">
                            Đã chọn <span data-bulk-count="students">0</span> sinh viên
                        </span>
                        <form data-bulk-form="students" method="POST" action="{{ route('admin.students.bulk-destroy') }}">
                            @csrf
                            <span data-bulk-inputs="students"></span>
                            <button type="button" data-bulk-submit="students"
                                data-confirm-title="Xóa các sinh viên đã chọn?"
                                data-confirm-message="Sẽ chuyển {n} sinh viên vào thùng rác (có thể khôi phục)."
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-red-600 px-3 text-[11px] font-semibold text-white hover:bg-red-700">
                                <x-icon name="delete" class="text-[14px]" />
                                Xóa đã chọn
                            </button>
                        </form>
                    </div>
                @endif

                @if ($students->count() > 0)
                    <div class="hidden w-full overflow-hidden rounded-lg border border-slate-100 md:block dark:border-slate-800">
                        <table class="w-full table-fixed text-left text-[10px]">
                            <colgroup>
                                @if ($canImportStudents)
                                    <col class="w-[4%]">
                                @endif
                                <col class="w-[16%]">
                                <col class="w-[26%]">
                                <col class="w-[22%]">
                                <col class="w-[12%]">
                                <col class="w-[12%]">
                                <col class="w-[8%]">
                            </colgroup>

                            <thead
                                class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    @if ($canImportStudents)
                                        <th class="px-2 py-2">
                                            <input type="checkbox" data-bulk-all="students"
                                                class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                        </th>
                                    @endif
                                    <th class="px-2 py-2">Mã sinh viên</th>
                                    <th class="px-2 py-2">Họ tên</th>
                                    <th class="px-2 py-2">Lớp</th>
                                    <th class="px-2 py-2">Tình trạng</th>
                                    <th class="px-2 py-2">Tài khoản</th>
                                    <th class="px-2 py-2 text-right">Xóa</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($students as $student)
                                    <tr data-student-id="{{ $student->id }}"
                                        class="student-row transition-colors hover:bg-slate-50 dark:hover:bg-slate-950">
                                        @if ($canImportStudents)
                                            <td class="px-2 py-2 align-top">
                                                <input type="checkbox" data-bulk-item="students" value="{{ $student->id }}"
                                                    class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                            </td>
                                        @endif
                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono font-extrabold text-slate-900 dark:text-slate-100"
                                                title="{{ $student->student_code }}">
                                                {{ $student->student_code }}
                                            </div>

                                            <div class="mt-0.5 text-[8px] font-bold text-slate-400">
                                                STT {{ $student->sheet_number ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $student->full_name }}">
                                                {{ $student->full_name ?: trim(($student->last_name ?? '') . ' ' . ($student->first_name ?? '')) ?: '--' }}
                                            </div>

                                            <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400">
                                                {{ optional($student->date_of_birth)->format('d/m/Y') ?: '--' }}
                                                @if ($student->gender)
                                                    · {{ $student->gender }}
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-lg border border-sky-200 bg-sky-50 px-2 py-0.5 font-mono text-[9px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                                {{ $student->class_code ?: '--' }}
                                            </span>

                                            @if ($student->class_name)
                                                <div class="mt-0.5 line-clamp-1 text-[9px] text-slate-500 dark:text-slate-400"
                                                    title="{{ $student->class_name }}">
                                                    {{ $student->class_name }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            @php
                                                $isActiveStudent = $student->student_status === 'Còn học';
                                            @endphp

                                            <span
                                                class="inline-flex rounded-lg border px-2 py-1 text-[9px] font-bold
                                                {{ $isActiveStudent
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                    : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300' }}">
                                                {{ $student->student_status ?: '--' }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            @if ($student->user_id)
                                                <span
                                                    class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    Đã có TK
                                                </span>
                                                <div class="mt-0.5 truncate text-[8px] text-slate-400"
                                                    title="{{ $student->user?->email }}">
                                                    {{ $student->user?->username ?: $student->student_code }}
                                                </div>
                                            @elseif ($canImportStudents)
                                                <form id="create-student-account-{{ $student->id }}" method="POST"
                                                    action="{{ route('admin.students.account', $student) }}">
                                                    @csrf

                                                    <button type="button"
                                                        data-confirm-form="create-student-account-{{ $student->id }}"
                                                        data-confirm-title="Tạo tài khoản sinh viên?"
                                                        data-confirm-message="Tạo tài khoản đăng nhập cho {{ $student->full_name ?: $student->student_code }} và gửi email thông tin đăng nhập."
                                                        class="inline-flex h-7 items-center justify-center gap-1 rounded-lg border border-sky-200 bg-white px-2 text-[9px] font-semibold text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300"
                                                        title="Tạo tài khoản">
                                                        <x-icon name="person_add" class="text-[13px]" />
                                                        Tạo TK
                                                    </button>
                                                </form>
                                            @endif
                                        </td>

                                        <td class="px-2 py-2 text-right align-top">
                                            @if ($canImportStudents)
                                            <form id="delete-student-{{ $student->id }}" method="POST"
                                                action="{{ route('admin.students.destroy', $student) }}">
                                                @csrf
                                                @method('DELETE')

                                                <button type="button"
                                                    data-confirm-form="delete-student-{{ $student->id }}"
                                                    data-confirm-title="Xóa sinh viên khỏi kho?"
                                                    data-confirm-message="Sinh viên {{ $student->full_name ?: $student->student_code }} sẽ bị xóa khỏi kho sinh viên. Dữ liệu bài chấm không bị xóa."
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                                    title="Xóa sinh viên">
                                                    <x-icon name="delete" class="text-[14px]" />
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-2 md:hidden">
                        @foreach ($students as $student)
                            @php
                                $isActiveStudent = $student->student_status === 'Còn học';
                            @endphp

                            <div data-student-id="{{ $student->id }}"
                                class="student-row rounded-lg border border-slate-200 bg-white p-3 transition-colors dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-start gap-2.5">
                                        @if ($canImportStudents)
                                            <input type="checkbox" data-bulk-item="students" value="{{ $student->id }}"
                                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                        @endif
                                        <div class="min-w-0">
                                            <div class="truncate text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                                {{ $student->full_name ?: trim(($student->last_name ?? '') . ' ' . ($student->first_name ?? '')) ?: '--' }}
                                            </div>
                                            <div class="mt-0.5 font-mono text-[11px] font-extrabold text-sky-700 dark:text-sky-300">
                                                {{ $student->student_code }}
                                            </div>
                                        </div>
                                    </div>

                                    <span
                                        class="inline-flex shrink-0 rounded-lg border px-2 py-1 text-[10px] font-bold
                                        {{ $isActiveStudent
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                            : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300' }}">
                                        {{ $student->student_status ?: '--' }}
                                    </span>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>Lớp:
                                        <b class="font-mono text-slate-700 dark:text-slate-200">{{ $student->class_code ?: '--' }}</b>
                                    </span>
                                    <span>NS: {{ optional($student->date_of_birth)->format('d/m/Y') ?: '--' }}</span>
                                    <span>{{ $student->gender ?: '--' }}</span>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                    <div class="min-w-0">
                                        @if ($student->user_id)
                                            <span
                                                class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                Đã có TK
                                            </span>
                                        @elseif ($canImportStudents)
                                            <form id="create-student-account-{{ $student->id }}-m" method="POST"
                                                action="{{ route('admin.students.account', $student) }}">
                                                @csrf

                                                <button type="button"
                                                    data-confirm-form="create-student-account-{{ $student->id }}-m"
                                                    data-confirm-title="Tạo tài khoản sinh viên?"
                                                    data-confirm-message="Tạo tài khoản đăng nhập cho {{ $student->full_name ?: $student->student_code }} và gửi email thông tin đăng nhập."
                                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-200 bg-white px-2.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                                                    <x-icon name="person_add" class="text-[14px]" />
                                                    Tạo TK
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">--</span>
                                        @endif
                                    </div>

                                    @if ($canImportStudents)
                                        <form id="delete-student-{{ $student->id }}-m" method="POST"
                                            action="{{ route('admin.students.destroy', $student) }}">
                                            @csrf
                                            @method('DELETE')

                                            <button type="button" data-confirm-form="delete-student-{{ $student->id }}-m"
                                                data-confirm-title="Xóa sinh viên khỏi kho?"
                                                data-confirm-message="Sinh viên {{ $student->full_name ?: $student->student_code }} sẽ bị xóa khỏi kho sinh viên. Dữ liệu bài chấm không bị xóa."
                                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                                title="Xóa sinh viên">
                                                <x-icon name="delete" class="text-[15px]" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3">
                        {{ $students->links() }}
                    </div>
                @else
                    <div
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <x-icon name="groups" class="text-[24px]" />
                        </div>

                        <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            Chưa có sinh viên trong kho
                        </div>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Hãy import file Excel danh sách sinh viên toàn trường để hệ thống có dữ liệu ghép bảng điểm.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    @if ($canImportStudents)
        @php
            $addInputClass =
                'h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900';
            $addLabelClass = 'mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400';
        @endphp

        <div id="add-student-modal" data-add-open="{{ $errors->any() && old('student_code') !== null ? '1' : '0' }}"
            class="fixed inset-0 z-[95] hidden items-center justify-center bg-slate-950/50 px-4 py-6">
            <div
                class="max-h-[90vh] w-full max-w-[640px] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
                <div
                    class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                    <h3 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        <x-icon name="person_add" class="text-[17px] text-sky-700 dark:text-sky-300" />
                        Thêm sinh viên thủ công
                    </h3>
                    <button type="button" data-close-add-student
                        class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <x-icon name="close" class="text-[17px]" />
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.students.add') }}">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 px-4 py-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="{{ $addLabelClass }}">Mã sinh viên <span class="text-red-500">*</span></label>
                            <input name="student_code" value="{{ old('student_code') }}" required
                                class="{{ $addInputClass }} font-mono" placeholder="VD: 1050080001">
                            @error('student_code')
                                <p class="mt-1 text-[10px] font-semibold text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Họ lót</label>
                            <input name="last_name" value="{{ old('last_name') }}" class="{{ $addInputClass }}"
                                placeholder="VD: Trần Hoàng">
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Tên</label>
                            <input name="first_name" value="{{ old('first_name') }}" class="{{ $addInputClass }}"
                                placeholder="VD: Khải">
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Ngày sinh</label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"
                                class="{{ $addInputClass }}">
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Giới tính</label>
                            <select name="gender" class="{{ $addInputClass }} leading-normal">
                                <option value="">-- Chọn --</option>
                                <option value="Nam" @selected(old('gender') === 'Nam')>Nam</option>
                                <option value="Nữ" @selected(old('gender') === 'Nữ')>Nữ</option>
                                <option value="Khác" @selected(old('gender') === 'Khác')>Khác</option>
                            </select>
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Mã lớp</label>
                            <input name="class_code" value="{{ old('class_code') }}" class="{{ $addInputClass }} font-mono"
                                placeholder="VD: T5_CNTT">
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">STT / Số tờ</label>
                            <input type="number" min="0" name="sheet_number" value="{{ old('sheet_number') }}"
                                class="{{ $addInputClass }}" placeholder="VD: 1">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $addLabelClass }}">Ghi chú tên lớp</label>
                            <input name="class_name" value="{{ old('class_name') }}" class="{{ $addInputClass }}"
                                placeholder="VD: ĐH Công nghệ thông tin K...">
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Năm vào</label>
                            <input name="admission_year" value="{{ old('admission_year') }}" class="{{ $addInputClass }}"
                                placeholder="VD: 2022">
                        </div>

                        <div>
                            <label class="{{ $addLabelClass }}">Khóa học</label>
                            <input name="cohort" value="{{ old('cohort') }}" class="{{ $addInputClass }}"
                                placeholder="VD: K... / 2022-2026">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $addLabelClass }}">Tình trạng</label>
                            <select name="student_status" class="{{ $addInputClass }} leading-normal">
                                @foreach (['Còn học', 'Bảo lưu', 'Thôi học', 'Đã tốt nghiệp'] as $statusOption)
                                    <option value="{{ $statusOption }}" @selected(old('student_status', 'Còn học') === $statusOption)>
                                        {{ $statusOption }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">
                            Sau khi thêm, hệ thống sẽ cuộn tới và làm nổi bật dòng vừa thêm.
                        </p>

                        <div class="flex shrink-0 gap-2">
                            <button type="button" data-close-add-student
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
    @endif

    <div id="students-confirm-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/50 px-4">
        <div
            class="w-full max-w-[420px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 id="students-confirm-title" class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    Xác nhận thao tác
                </h3>
            </div>

            <div class="px-4 py-3">
                <p id="students-confirm-message" class="text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                    Bạn có chắc muốn thực hiện thao tác này?
                </p>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                <button type="button" id="btn-students-confirm-cancel"
                    class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    Hủy
                </button>

                <button type="button" id="btn-students-confirm-submit"
                    class="inline-flex h-8 items-center justify-center rounded-lg bg-red-700 px-3 text-[11px] font-semibold text-white hover:bg-red-800">
                    Xác nhận
                </button>
            </div>
        </div>
    </div>

    <div id="students-loading-modal"
        class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[380px] rounded-lg border border-slate-200 bg-white p-5 text-center shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div
                class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                <x-icon name="progress_activity" class="animate-spin text-[25px]" />
            </div>

            <div id="students-loading-title" class="mt-3 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                Đang xử lý
            </div>

            <p id="students-loading-message" class="mt-1 text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                Vui lòng chờ trong giây lát...
            </p>

            <div class="mt-3 text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                Không tắt trang hoặc bấm thao tác khác trong lúc hệ thống xử lý file.
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-scroll-target]').forEach((button) => {
                button.addEventListener('click', () => {
                    const target = document.getElementById(button.dataset.scrollTarget);

                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start',
                        });
                    }
                });
            });

            const addModal = document.getElementById('add-student-modal');

            const openAddModal = () => {
                if (!addModal) return;
                addModal.classList.remove('hidden');
                addModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                addModal.querySelector('input[name="student_code"]')?.focus();
            };

            const closeAddModal = () => {
                if (!addModal) return;
                addModal.classList.add('hidden');
                addModal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            document.querySelectorAll('[data-open-add-student]').forEach((button) => {
                button.addEventListener('click', openAddModal);
            });

            document.querySelectorAll('[data-close-add-student]').forEach((button) => {
                button.addEventListener('click', closeAddModal);
            });

            addModal?.addEventListener('click', (event) => {
                if (event.target === addModal) {
                    closeAddModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeAddModal();
                }
            });

            if (addModal?.dataset.addOpen === '1') {
                openAddModal();
            }

            const highlightId = @json(session('highlight_student_id'));

            if (highlightId) {
                const rows = document.querySelectorAll(`.student-row[data-student-id="${highlightId}"]`);

                if (rows.length) {
                    const visible = Array.from(rows).find((row) => row.offsetParent !== null) || rows[0];

                    setTimeout(() => {
                        visible.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center',
                        });
                        rows.forEach((row) => row.classList.add('row-highlight'));
                        setTimeout(() => rows.forEach((row) => row.classList.remove('row-highlight')), 3400);
                    }, 250);
                }
            }

            const loadingModal = document.getElementById('students-loading-modal');
            const loadingTitle = document.getElementById('students-loading-title');
            const loadingMessage = document.getElementById('students-loading-message');

            const showLoading = (title, message) => {
                if (!loadingModal) {
                    return;
                }

                if (loadingTitle) {
                    loadingTitle.textContent = title || 'Đang xử lý';
                }

                if (loadingMessage) {
                    loadingMessage.textContent = message || 'Vui lòng chờ trong giây lát...';
                }

                loadingModal.classList.remove('hidden');
                loadingModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            document.querySelectorAll('.js-loading-submit').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }

                    form.dataset.submitting = '1';

                    showLoading(
                        form.dataset.loadingTitle,
                        form.dataset.loadingMessage
                    );

                    form.querySelectorAll('button[type="submit"]').forEach((button) => {
                        button.disabled = true;
                        button.classList.add('opacity-70', 'cursor-not-allowed');
                    });
                });
            });

            const confirmModal = document.getElementById('students-confirm-modal');
            const confirmTitle = document.getElementById('students-confirm-title');
            const confirmMessage = document.getElementById('students-confirm-message');
            const confirmCancel = document.getElementById('btn-students-confirm-cancel');
            const confirmSubmit = document.getElementById('btn-students-confirm-submit');

            let targetForm = null;

            const closeConfirm = () => {
                if (!confirmModal) {
                    return;
                }

                confirmModal.classList.add('hidden');
                confirmModal.classList.remove('flex');
                targetForm = null;
            };

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-confirm-form]');

                if (!button) {
                    return;
                }

                const formId = button.dataset.confirmForm;
                targetForm = document.getElementById(formId);

                if (!targetForm || !confirmModal) {
                    return;
                }

                confirmTitle.textContent = button.dataset.confirmTitle || 'Xác nhận thao tác';
                confirmMessage.textContent = button.dataset.confirmMessage ||
                    'Bạn có chắc muốn thực hiện thao tác này?';

                confirmModal.classList.remove('hidden');
                confirmModal.classList.add('flex');
            });

            confirmCancel?.addEventListener('click', closeConfirm);

            confirmModal?.addEventListener('click', (event) => {
                if (event.target === confirmModal) {
                    closeConfirm();
                }
            });

            confirmSubmit?.addEventListener('click', () => {
                if (targetForm) {
                    targetForm.submit();
                }
            });
        });
    </script>
@endsection

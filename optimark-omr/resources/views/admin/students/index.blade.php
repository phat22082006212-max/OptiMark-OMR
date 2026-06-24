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
                class="rounded-[2px] border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="mb-1 flex items-center gap-2 font-bold">
                    <span class="material-symbols-outlined text-[15px]">warning</span>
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
                                class="inline-flex items-center gap-1 rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-[14px]">groups</span>
                                Student Repository
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['total_students'] ?? 0) }} sinh viên
                            </span>

                            @if ($hasFilter)
                                <span
                                    class="inline-flex items-center rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Kho sinh viên Công nghệ thông tin
                        </h1>

                        <p class="mt-1 max-w-[820px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Admin import dữ liệu vào Kho sinh viên toàn trường, hệ thống tự lọc theo cột
                            <span class="font-bold text-slate-700 dark:text-slate-200">Ghi chú tên lớp</span>
                            để lấy sinh viên Công nghệ thông tin. Khi chấm bài, hệ thống sẽ dùng MSSV AI đọc được để ghép
                            với kho sinh viên này, lấy STT, họ tên, ngày sinh và lớp cho bảng điểm.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('admin.dashboard') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[15px]">dashboard</span>
                            Dashboard
                        </a>

                        <button type="button" data-scroll-target="student-import-card"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[15px]">upload_file</span>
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
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">groups</span>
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
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-[22px]">verified</span>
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
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <span class="material-symbols-outlined text-[22px]">class</span>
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
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        <span class="material-symbols-outlined text-[22px]">schedule</span>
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
                            <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                upload_file
                            </span>
                            Import kho sinh viên toàn trường
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Hệ thống sẽ tự dò dòng tiêu đề và lấy các cột: STT, Mã sinh viên, Họ lót, Tên, Ngày sinh,
                            Giới tính, Mã lớp, Ghi chú tên lớp, Năm vào, Khóa học, Tình trạng.
                        </p>
                    </div>

                    <span
                        class="inline-flex h-7 w-fit items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        XLSX / XLS / CSV
                    </span>
                </div>
            </div>

            <div class="app-card-body">
                <form id="school-student-import-form" method="POST" action="{{ route('admin.students.store') }}"
                    enctype="multipart/form-data" class="space-y-3 js-loading-submit"
                    data-loading-title="Đang import kho sinh viên"
                    data-loading-message="Hệ thống đang đọc file Excel, lọc sinh viên Công nghệ thông tin và cập nhật dữ liệu. Vui lòng chờ...">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-12">
                        <div class="xl:col-span-4">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                File danh sách sinh viên
                            </label>

                            <input type="file" name="student_file" accept=".xlsx,.xls,.csv" required
                                class="block h-10 w-full rounded-[2px] border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 file:mr-2 file:h-8 file:rounded-[2px] file:border-0 file:bg-slate-100 file:px-2 file:text-[10px] file:font-bold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:file:bg-slate-800 dark:file:text-slate-200">
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Lọc theo ghi chú tên lớp
                            </label>

                            <input type="text" name="major_keyword"
                                value="{{ old('major_keyword', 'Công nghệ thông tin') }}"
                                class="h-10 w-full rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900"
                                placeholder="VD: Công nghệ thông tin">
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tùy chọn import
                            </label>

                            <div
                                class="flex h-10 items-center rounded-[2px] border border-slate-300 bg-slate-50 px-2 dark:border-slate-700 dark:bg-slate-950">
                                <label
                                    class="flex items-center gap-2 text-[10px] font-semibold text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" name="only_active" value="1" checked
                                        class="h-3.5 w-3.5 rounded-[2px] border-slate-300 text-blue-700 focus:ring-blue-500">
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
                                class="flex h-10 items-center rounded-[2px] border border-red-200 bg-red-50 px-2 dark:border-red-900 dark:bg-red-950/30">
                                <label
                                    class="flex items-center gap-2 text-[10px] font-semibold text-red-700 dark:text-red-300">
                                    <input type="checkbox" name="clear_existing" value="1"
                                        class="h-3.5 w-3.5 rounded-[2px] border-red-300 text-red-700 focus:ring-red-500">
                                    Xóa kho cũ
                                </label>
                            </div>
                        </div>
                        --}}
                    </div>

                    <div
                        class="rounded-[2px] border border-blue-200 bg-blue-50 px-3 py-2 text-[10px] leading-5 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <div class="font-extrabold">Gợi ý cấu trúc file Excel:</div>
                        <div>
                            Cần có cột <span class="font-bold">Mã sinh viên</span> và
                            <span class="font-bold">Ghi chú tên lớp</span>.
                            Hệ thống sẽ lọc các dòng có ghi chú tên lớp chứa
                            <span class="font-bold">Công nghệ thông tin</span>.
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                            Nên kiểm tra kỹ file Excel trước khi import. Nếu cần làm mới toàn bộ kho, hãy thực hiện sau khi
                            đã sao lưu dữ liệu.
                        </div>

                        <button type="submit"
                            class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-4 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[15px]">upload</span>
                            Import kho sinh viên
                        </button>
                    </div>
                </form>
            </div>
        </section>
        @endif

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('admin.students.index') }}"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                table
                            </span>
                            Danh sách sinh viên trong kho
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo MSSV, họ tên, mã lớp, ghi chú tên lớp hoặc tình trạng sinh viên.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-5 xl:max-w-[960px]">
                        <select name="class_code"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                            <option value="">Tất cả mã lớp</option>
                            @foreach ($classCodes as $classCode)
                                <option value="{{ $classCode }}" @selected(request('class_code') === $classCode)>
                                    {{ $classCode }}
                                </option>
                            @endforeach
                        </select>

                        <select name="student_status"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                            <option value="">Tất cả tình trạng</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(request('student_status') === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="MSSV, họ tên, lớp..."
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-2 text-[10px] font-semibold text-white hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[14px]">search</span>
                            Lọc
                        </button>

                        <a href="{{ route('admin.students.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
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
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-3 text-[10px] font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[14px]">group_add</span>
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
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-red-300 bg-white px-3 text-[10px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            Xóa toàn bộ kho sinh viên
                        </button>
                    </form>
                @endif
                --}}
            </div>

            <div class="app-card-body overflow-hidden">
                @if ($students->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1240px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[5%]">
                                <col class="w-[13%]">
                                <col class="w-[17%]">
                                <col class="w-[9%]">
                                <col class="w-[7%]">
                                <col class="w-[9%]">
                                <col class="w-[18%]">
                                <col class="w-[8%]">
                                <col class="w-[8%]">
                                <col class="w-[6%]">
                            </colgroup>

                            <thead
                                class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">STT</th>
                                    <th class="px-2 py-2">Mã sinh viên</th>
                                    <th class="px-2 py-2">Họ tên</th>
                                    <th class="px-2 py-2">Ngày sinh</th>
                                    <th class="px-2 py-2">Giới tính</th>
                                    <th class="px-2 py-2">Mã lớp</th>
                                    <th class="px-2 py-2">Ghi chú tên lớp</th>
                                    <th class="px-2 py-2">Tình trạng</th>
                                    <th class="px-2 py-2">Tài khoản</th>
                                    <th class="px-2 py-2 text-right">Xóa</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($students as $student)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top">
                                            <div class="font-mono font-bold text-slate-700 dark:text-slate-200">
                                                {{ $student->sheet_number ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono font-extrabold text-slate-900 dark:text-slate-100"
                                                title="{{ $student->student_code }}">
                                                {{ $student->student_code }}
                                            </div>

                                            <div class="mt-0.5 text-[8px] font-bold text-blue-700 dark:text-blue-300">
                                                Key {{ $student->student_code_key ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $student->full_name }}">
                                                {{ $student->full_name ?: trim(($student->last_name ?? '') . ' ' . ($student->first_name ?? '')) ?: '--' }}
                                            </div>

                                            <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400">
                                                {{ $student->last_name ?: '--' }} · {{ $student->first_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                            {{ optional($student->date_of_birth)->format('d/m/Y') ?: '--' }}
                                        </td>

                                        <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                            {{ $student->gender ?: '--' }}
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 font-mono text-[9px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                                {{ $student->class_code ?: '--' }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="line-clamp-2 text-[10px] leading-4 text-slate-600 dark:text-slate-300"
                                                title="{{ $student->class_name }}">
                                                {{ $student->class_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            @php
                                                $isActiveStudent = $student->student_status === 'Còn học';
                                            @endphp

                                            <span
                                                class="inline-flex rounded-[2px] border px-2 py-1 text-[9px] font-bold
                                                {{ $isActiveStudent
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                    : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300' }}">
                                                {{ $student->student_status ?: '--' }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            @if ($student->user_id)
                                                <span
                                                    class="inline-flex rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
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
                                                        class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-blue-200 bg-white px-2 text-[9px] font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300"
                                                        title="Tạo tài khoản">
                                                        <span
                                                            class="material-symbols-outlined text-[13px]">person_add</span>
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
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                                    title="Xóa sinh viên">
                                                    <span class="material-symbols-outlined text-[14px]">delete</span>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $students->links() }}
                    </div>
                @else
                    <div
                        class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                            <span class="material-symbols-outlined text-[24px]">groups</span>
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

    <div id="students-confirm-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/50 px-4">
        <div
            class="w-full max-w-[420px] rounded-[2px] border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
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
                    class="inline-flex h-8 items-center justify-center rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    Hủy
                </button>

                <button type="button" id="btn-students-confirm-submit"
                    class="inline-flex h-8 items-center justify-center rounded-[2px] bg-red-700 px-3 text-[11px] font-semibold text-white hover:bg-red-800">
                    Xác nhận
                </button>
            </div>
        </div>
    </div>

    <div id="students-loading-modal"
        class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/60 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[380px] rounded-[2px] border border-slate-200 bg-white p-5 text-center shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div
                class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                <span class="material-symbols-outlined animate-spin text-[25px]">progress_activity</span>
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

            document.querySelectorAll('[data-confirm-form]').forEach((button) => {
                button.addEventListener('click', () => {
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

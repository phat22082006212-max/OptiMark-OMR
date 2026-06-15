@extends('layouts.app')

@section('page_title', 'Import danh sách sinh viên')

@section('content')
    @php
        $selectedExam = $selectedExamId ? $exams->firstWhere('id', $selectedExamId) : null;
        $selectedExamCode = $selectedExamCodeId ? $examCodes->firstWhere('id', $selectedExamCodeId) : null;
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('teacher.dashboard'), 'icon' => 'home'],
            ['label' => 'Import danh sách'],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-emerald-100 opacity-60 blur-2xl dark:bg-emerald-900/40">
                </div>

                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-[14px]">upload_file</span>
                                Import Excel
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                XLSX / XLS / CSV
                            </span>
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Quản lý import danh sách sinh viên
                        </h1>

                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Import danh sách sinh viên theo từng mã đề để ghép điểm với MSSV AI đọc được, kiểm tra thiếu
                            bài,
                            bài ngoài danh sách và xuất kết quả hoàn chỉnh.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('teacher.import.template') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-emerald-300 bg-white px-3 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[15px]">download</span>
                            Tải file mẫu
                        </a>

                        <a href="{{ route('teacher.import.export', request()->query()) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-3 text-[11px] font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[15px]">ios_share</span>
                            Xuất danh sách
                        </a>

                        <a href="{{ route('teacher.results.index') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[15px]">analytics</span>
                            Qua kết quả
                        </a>
                    </div>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div
                class="rounded-[2px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div
                class="rounded-[2px] border border-red-200 bg-red-50 px-4 py-3 text-[11px] font-semibold text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <section class="app-card border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/30 ui-reveal">
                <div class="px-4 py-3 text-[11px] font-semibold text-red-700 dark:text-red-300">
                    @foreach ($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (session('import_errors') && count(session('import_errors')) > 0)
            <section class="app-card border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30 ui-reveal">
                <div class="px-4 py-3">
                    <div class="mb-2 flex items-center gap-2 text-[12px] font-bold text-amber-800 dark:text-amber-200">
                        <span class="material-symbols-outlined text-[17px]">warning</span>
                        Một số dòng chưa import được
                    </div>

                    <div class="space-y-1 text-[11px] text-amber-700 dark:text-amber-300">
                        @foreach (session('import_errors') as $error)
                            <div>• {{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Đang hiển thị
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['total_students'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-[22px]">groups</span>
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Theo bộ lọc hiện tại.
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tổng đã import
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-blue-700 dark:text-blue-300">
                            {{ number_format($summary['total_all_students'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">database</span>
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Toàn bộ danh sách của giảng viên.
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Kỳ thi
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($summary['total_exams'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        <span class="material-symbols-outlined text-[22px]">description</span>
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Kỳ thi thuộc tài khoản hiện tại.
                </div>
            </div>

            <div class="app-card p-4 ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Mã đề
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($summary['total_exam_codes'] ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <span class="material-symbols-outlined text-[22px]">confirmation_number</span>
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Mỗi mã đề có danh sách riêng.
                </div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                upload_file
                            </span>
                            Import danh sách sinh viên theo mã đề
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            File Excel nên có các cột: MSSV, Họ tên. Tùy chọn: STT, Lớp, Ngày sinh, Mã đề.
                        </p>
                    </div>

                    <span
                        class="inline-flex h-7 w-fit items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        XLSX / XLS / CSV
                    </span>
                </div>
            </div>

            <div class="app-card-body">
                <form method="POST" action="{{ route('teacher.import.store') }}" enctype="multipart/form-data"
                    class="space-y-3">
                    @csrf

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-12">
                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Kỳ thi
                            </label>

                            <select id="import-exam-filter"
                                class="h-10 w-full rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                                <option value="">-- Chọn kỳ thi --</option>
                                @foreach ($exams as $exam)
                                    <option value="{{ $exam->id }}" @selected((int) $selectedExamId === (int) $exam->id)>
                                        {{ $exam->subject_code }} - {{ $exam->subject_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã đề cần import
                            </label>

                            <select name="exam_code_id" id="import-exam-code-id" required
                                class="h-10 w-full rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                                <option value="">-- Chọn mã đề --</option>

                                @foreach ($examCodes as $code)
                                    <option value="{{ $code->id }}" data-exam-id="{{ $code->exam_id }}"
                                        @selected((int) $selectedExamCodeId === (int) $code->id)>
                                        {{ $code->exam->subject_code ?? 'Kỳ thi' }} · Mã đề {{ $code->code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                File danh sách
                            </label>

                            <input type="file" name="roster_file" accept=".xlsx,.xls,.csv" required
                                class="block h-10 w-full rounded-[2px] border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 file:mr-2 file:h-8 file:rounded-[2px] file:border-0 file:bg-slate-100 file:px-2 file:text-[10px] file:font-bold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:file:bg-slate-800 dark:file:text-slate-200">
                        </div>

                        <div class="xl:col-span-3">
                            <label
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tùy chọn
                            </label>

                            <div
                                class="flex h-10 items-center rounded-[2px] border border-slate-300 bg-slate-50 px-2 dark:border-slate-700 dark:bg-slate-950">
                                <label
                                    class="flex items-center gap-2 text-[10px] font-semibold text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" name="clear_existing" value="1"
                                        class="h-3.5 w-3.5 rounded-[2px] border-slate-300 text-blue-700 focus:ring-blue-500">
                                    Xóa danh sách cũ của mã đề này
                                </label>
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-blue-200 bg-blue-50 px-3 py-2 text-[10px] leading-5 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <div class="font-extrabold">File Excel nên có các cột:</div>
                        <div>
                            Bắt buộc: <span class="font-bold">MSSV, Họ tên</span>.
                            Tùy chọn: <span class="font-bold">STT, Lớp, Ngày sinh, Mã đề</span>.
                            Nếu file có cột Mã đề, hệ thống chỉ import các dòng đúng với mã đề đang chọn.
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-[10px] text-slate-500 dark:text-slate-400">
                            MSSV 11 số trong danh sách sẽ được lưu thêm khóa 10 số cuối để ghép với phiếu OMR.
                        </div>

                        <button type="submit"
                            class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-4 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[15px]">upload</span>
                            Import danh sách
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <form method="GET" action="{{ route('teacher.import.index') }}"
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                groups
                            </span>
                            Danh sách sinh viên đã import
                        </h2>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Lọc theo kỳ thi, mã đề hoặc tìm nhanh theo MSSV, họ tên, STT.
                        </p>
                    </div>

                    <div class="grid w-full grid-cols-1 gap-2 md:grid-cols-5 xl:max-w-[900px]">
                        <select name="exam_id" id="filter-exam-id"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                            <option value="">Tất cả kỳ thi</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}" @selected((int) $selectedExamId === (int) $exam->id)>
                                    {{ $exam->subject_code }}
                                </option>
                            @endforeach
                        </select>

                        <select name="exam_code_id" id="filter-exam-code-id"
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold leading-normal text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">
                            <option value="">Tất cả mã đề</option>
                            @foreach ($examCodes as $code)
                                <option value="{{ $code->id }}" data-exam-id="{{ $code->exam_id }}"
                                    @selected((int) $selectedExamCodeId === (int) $code->id)>
                                    {{ $code->exam->subject_code ?? 'Kỳ thi' }} · {{ $code->code }}
                                </option>
                            @endforeach
                        </select>

                        <input type="text" name="keyword" value="{{ request('keyword') }}"
                            placeholder="MSSV, tên, STT..."
                            class="h-10 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 outline-none placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900">

                        <button type="submit"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-2 text-[10px] font-semibold text-white hover:bg-blue-800">
                            <span class="material-symbols-outlined text-[14px]">search</span>
                            Lọc
                        </button>

                        <a href="{{ route('teacher.import.index') }}"
                            class="inline-flex h-10 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            Xóa lọc
                        </a>
                    </div>
                </form>

                @if ($selectedExamCode)
                    <form id="clear-import-form" method="POST" action="{{ route('teacher.import.clear') }}"
                        class="mt-3">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="exam_code_id" value="{{ $selectedExamCode->id }}">

                        <button type="button" data-confirm-form="clear-import-form"
                            data-confirm-title="Xóa danh sách mã đề?"
                            data-confirm-message="Thao tác này sẽ xóa toàn bộ danh sách sinh viên đã import của mã đề {{ $selectedExamCode->code }}. Dữ liệu bài chấm vẫn được giữ nguyên."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-red-300 bg-white px-3 text-[10px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            Xóa danh sách mã đề {{ $selectedExamCode->code }}
                        </button>
                    </form>
                @endif
            </div>

            <div class="app-card-body overflow-hidden">
                @if ($students->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[980px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[7%]">
                                <col class="w-[17%]">
                                <col class="w-[23%]">
                                <col class="w-[12%]">
                                <col class="w-[13%]">
                                <col class="w-[9%]">
                                <col class="w-[13%]">
                                <col class="w-[6%]">
                            </colgroup>

                            <thead
                                class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">STT</th>
                                    <th class="px-2 py-2">MSSV</th>
                                    <th class="px-2 py-2">Họ tên</th>
                                    <th class="px-2 py-2">Ngày sinh</th>
                                    <th class="px-2 py-2">Kỳ thi</th>
                                    <th class="px-2 py-2">Mã đề</th>
                                    <th class="px-2 py-2">Import</th>
                                    <th class="px-2 py-2 text-right">Xóa</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($students as $student)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top">
                                            <div class="font-mono font-bold text-slate-700 dark:text-slate-200">
                                                {{ $student->sheet_number ?: $student->sort_order ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-mono font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $student->student_code }}">
                                                {{ $student->student_code }}
                                            </div>

                                            @if (!empty($student->extra_data['student_code_match_key']))
                                                <div class="mt-0.5 text-[8px] font-bold text-blue-700 dark:text-blue-300">
                                                    10 số cuối {{ $student->extra_data['student_code_match_key'] }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $student->student_name }}">
                                                {{ $student->student_name ?: '--' }}
                                            </div>

                                            <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400">
                                                {{ $student->class_group ?: 'Chưa có lớp' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                            {{ optional($student->date_of_birth)->format('d/m/Y') ?: '--' }}
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <div class="truncate font-bold text-slate-800 dark:text-slate-100"
                                                title="{{ $student->exam->subject_code ?? '--' }}">
                                                {{ $student->exam->subject_code ?? '--' }}
                                            </div>

                                            <div class="mt-0.5 truncate text-[9px] text-slate-500"
                                                title="{{ $student->exam->subject_name ?? '--' }}">
                                                {{ $student->exam->subject_name ?? '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 align-top">
                                            <span
                                                class="inline-flex rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 font-mono text-[9px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                                {{ $student->examCode->code ?? '--' }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2 align-top text-[9px] text-slate-500 dark:text-slate-400">
                                            <div>{{ optional($student->imported_at)->format('d/m H:i') ?: '--' }}</div>
                                            <div class="mt-0.5 truncate"
                                                title="{{ $student->extra_data['original_filename'] ?? '' }}">
                                                {{ $student->extra_data['original_filename'] ?? '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 text-right align-top">
                                            <form id="delete-student-{{ $student->id }}" method="POST"
                                                action="{{ route('teacher.import.destroy', $student) }}">
                                                @csrf
                                                @method('DELETE')

                                                <button type="button"
                                                    data-confirm-form="delete-student-{{ $student->id }}"
                                                    data-confirm-title="Xóa sinh viên khỏi danh sách?"
                                                    data-confirm-message="Sinh viên {{ $student->student_name ?: $student->student_code }} sẽ bị xóa khỏi danh sách import. Dữ liệu bài chấm không bị xóa."
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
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
                            Chưa có danh sách sinh viên
                        </div>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Hãy chọn mã đề và import file danh sách sinh viên để bắt đầu ghép điểm.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div id="import-confirm-modal" class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/50 px-4">
        <div
            class="w-full max-w-[420px] rounded-[2px] border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 id="import-confirm-title" class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    Xác nhận thao tác
                </h3>
            </div>

            <div class="px-4 py-3">
                <p id="import-confirm-message" class="text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                    Bạn có chắc muốn thực hiện thao tác này?
                </p>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                <button type="button" id="btn-import-confirm-cancel"
                    class="inline-flex h-8 items-center justify-center rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    Hủy
                </button>

                <button type="button" id="btn-import-confirm-submit"
                    class="inline-flex h-8 items-center justify-center rounded-[2px] bg-red-700 px-3 text-[11px] font-semibold text-white hover:bg-red-800">
                    Xác nhận xóa
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            function filterExamCodeOptions(examSelectId, codeSelectId) {
                const examSelect = document.getElementById(examSelectId);
                const codeSelect = document.getElementById(codeSelectId);

                if (!examSelect || !codeSelect) {
                    return;
                }

                const syncOptions = () => {
                    const selectedExamId = examSelect.value;

                    Array.from(codeSelect.options).forEach((option) => {
                        if (!option.value) {
                            option.hidden = false;
                            return;
                        }

                        const optionExamId = option.dataset.examId || '';
                        option.hidden = selectedExamId !== '' && optionExamId !== selectedExamId;
                    });

                    const selectedOption = codeSelect.options[codeSelect.selectedIndex];

                    if (selectedOption && selectedOption.hidden) {
                        codeSelect.value = '';
                    }
                };

                examSelect.addEventListener('change', syncOptions);
                syncOptions();
            }

            filterExamCodeOptions('import-exam-filter', 'import-exam-code-id');
            filterExamCodeOptions('filter-exam-id', 'filter-exam-code-id');

            const modal = document.getElementById('import-confirm-modal');
            const titleEl = document.getElementById('import-confirm-title');
            const messageEl = document.getElementById('import-confirm-message');
            const cancelBtn = document.getElementById('btn-import-confirm-cancel');
            const submitBtn = document.getElementById('btn-import-confirm-submit');
            let targetForm = null;

            const closeModal = () => {
                if (!modal) {
                    return;
                }

                modal.classList.add('hidden');
                modal.classList.remove('flex');
                targetForm = null;
            };

            document.querySelectorAll('[data-confirm-form]').forEach((button) => {
                button.addEventListener('click', () => {
                    const formId = button.dataset.confirmForm;
                    targetForm = document.getElementById(formId);

                    if (!targetForm || !modal) {
                        return;
                    }

                    titleEl.textContent = button.dataset.confirmTitle || 'Xác nhận thao tác';
                    messageEl.textContent = button.dataset.confirmMessage ||
                        'Bạn có chắc muốn thực hiện thao tác này?';

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                });
            });

            cancelBtn?.addEventListener('click', closeModal);

            modal?.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            submitBtn?.addEventListener('click', () => {
                if (targetForm) {
                    targetForm.submit();
                }
            });
        });
    </script>
@endsection

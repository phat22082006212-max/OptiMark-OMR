@extends('layouts.app')

@section('page_title', 'Kết quả chấm bài')

@section('content')
    @php
        $decodeWarnings = function ($warnings) {
            if (is_string($warnings)) {
                $decoded = json_decode($warnings, true);
                return is_array($decoded) ? $decoded : [];
            }

            return is_array($warnings) ? $warnings : [];
        };

        $statusMap = [
            'graded' => [
                'label' => 'Đã chấm',
                'short' => 'OK',
                'badge' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                'row' => 'hover:bg-slate-50 dark:hover:bg-slate-950',
                'dot' => 'bg-emerald-500',
            ],
            'warning' => [
                'label' => 'Cảnh báo',
                'short' => 'Cảnh báo',
                'badge' =>
                    'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                'row' => 'bg-amber-50/50 dark:bg-amber-950/20',
                'dot' => 'bg-amber-500',
            ],
            'manual_review' => [
                'label' => 'Cần kiểm tra',
                'short' => 'Kiểm tra',
                'badge' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                'row' => 'bg-red-50/50 dark:bg-red-950/20',
                'dot' => 'bg-red-500',
            ],
            'reviewed' => [
                'label' => 'Đã hiệu chỉnh',
                'short' => 'Đã sửa',
                'badge' =>
                    'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300',
                'row' => 'bg-violet-50/50 dark:bg-violet-950/20',
                'dot' => 'bg-violet-500',
            ],
        ];

        $currentFilters = [
            'exam_id' => request('exam_id'),
            'exam_code_id' => request('exam_code_id'),
            'batch_id' => request('batch_id'),
            'status' => request('status'),
            'student_code' => request('student_code'),
        ];

        $hasAnyFilter = collect($currentFilters)->filter(fn($value) => filled($value))->isNotEmpty();

        $averageScore = $summary['average_score'] ?? 0;
        $maxScore = $summary['max_score'] ?? 0;
        $minScore = $summary['min_score'] ?? 0;
        $total = $summary['total'] ?? 0;
        $completeResults = $completeResults ?? collect();
        $extraSubmissions = $extraSubmissions ?? collect();

        $completeSummary = $completeSummary ?? [
            'total_students' => 0,
            'matched' => 0,
            'missing' => 0,
            'duplicate' => 0,
            'mismatch' => 0,
            'extra' => 0,
            'warning' => 0,
            'reviewed' => 0,
            'matched_by_student_code' => 0,
            'matched_by_sheet_number' => 0,
        ];

        $selectedCompleteExamCode = $selectedCompleteExamCode ?? null;
    @endphp

    <style>
        .result-table-fixed td,
        .result-table-fixed th {
            overflow: hidden;
        }
    </style>

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard',
                'url' => route('teacher.dashboard'),
                'icon' => 'home',
            ],
            [
                'label' => 'Kết quả',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="px-4 py-4">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">leaderboard</span>
                                Results
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($total) }} bài chấm
                            </span>

                            @if ($hasAnyFilter)
                                <span
                                    class="inline-flex items-center rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                    Đang lọc dữ liệu
                                </span>
                            @endif
                        </div>

                        <h1 class="text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            Kết quả chấm bài
                        </h1>

                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Tổng hợp điểm sau khi AI chấm bài và giảng viên hiệu chỉnh. Nên kiểm tra các bài có cảnh báo
                            trước khi xuất bảng điểm chính thức.
                        </p>
                    </div>
                    @if (request()->filled('batch_id'))
                        <div
                            class="mt-3 flex flex-col gap-2 rounded-[2px] border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-start gap-2">
                                <span class="material-symbols-outlined mt-0.5 text-[15px]">filter_alt</span>

                                <div class="min-w-0">
                                    <div class="font-bold">
                                        Đang xem kết quả trong đợt chấm
                                    </div>

                                    <div class="mt-0.5 truncate">
                                        @if (!empty($selectedBatch))
                                            {{ $selectedBatch->title }}
                                            @if ($selectedBatch->exam)
                                                · {{ $selectedBatch->exam->subject_code }}
                                            @endif
                                            @if ($selectedBatch->examCode)
                                                · Mã đề {{ $selectedBatch->examCode->code }}
                                            @endif
                                        @else
                                            Đợt #{{ request('batch_id') }}
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <a href="{{ route('teacher.results.index', request()->except('batch_id')) }}"
                                class="inline-flex h-7 shrink-0 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-2 text-[10px] font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[13px]">close</span>
                                Bỏ lọc đợt
                            </a>
                        </div>
                    @endif

                    <div class="flex shrink-0 flex-col items-start gap-2 xl:items-end">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('teacher.grading.index') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <span class="material-symbols-outlined text-[15px]">fact_check</span>
                                Chấm bài
                            </a>

                            <a href="{{ route('teacher.results.export', request()->query()) }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-emerald-300 bg-white px-3 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-[15px]">download</span>
                                Xuất bài đã chấm
                            </a>
                        </div>

                        @if ($selectedCompleteExamCode)
                            <div
                                class="flex max-w-full flex-wrap items-center justify-end gap-2 rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-2 dark:border-emerald-900 dark:bg-emerald-950/40">
                                <span
                                    class="inline-flex h-7 items-center gap-1 rounded-[2px] bg-white px-2 text-[10px] font-bold text-emerald-700 dark:bg-slate-900 dark:text-emerald-300">
                                    <span class="material-symbols-outlined text-[13px]">description</span>
                                    {{ $selectedCompleteExamCode->exam->subject_code ?? 'Kỳ thi' }}
                                </span>

                                <span
                                    class="inline-flex h-7 items-center rounded-[2px] bg-white px-2 font-mono text-[10px] font-bold text-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                    Mã đề {{ $selectedCompleteExamCode->code }}
                                </span>

                                <form method="GET" action="{{ route('teacher.results.export') }}"
                                    class="flex flex-wrap items-center gap-2">
                                    @foreach (request()->except(['format', 'include_extra', 'exam_code_id']) as $key => $value)
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endforeach

                                    <input type="hidden" name="exam_code_id" value="{{ $selectedCompleteExamCode->id }}">

                                    <label
                                        class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-[2px] border border-amber-200 bg-amber-50 px-2 text-[10px] font-semibold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                        <input type="checkbox" name="include_extra" value="1"
                                            class="h-3.5 w-3.5 rounded-[2px] border-amber-300 text-amber-600 focus:ring-amber-500">
                                        Kèm bài ngoài DS
                                    </label>

                                    <button type="submit" name="format" value="score_sheet"
                                        class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] bg-emerald-700 px-2 text-[10px] font-semibold text-white transition hover:bg-emerald-800">
                                        <span class="material-symbols-outlined text-[13px]">download</span>
                                        Xuất phiếu ghi điểm
                                    </button>

                                    <button type="submit" name="format" value="score_sheet_pdf"
                                        class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] bg-red-700 px-2 text-[10px] font-semibold text-white transition hover:bg-red-800">
                                        <span class="material-symbols-outlined text-[13px]">picture_as_pdf</span>
                                        Xuất PDF
                                    </button>

                                    <button type="submit" name="format" value="table"
                                        class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-emerald-300 bg-white px-2 text-[10px] font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                        <span class="material-symbols-outlined text-[13px]">table</span>
                                        Xuất bảng
                                    </button>
                                </form>
                            </div>
                        @else
                            <div
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-amber-200 bg-amber-50 px-3 text-[10px] font-semibold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                <span class="material-symbols-outlined text-[14px]">info</span>
                                Chọn mã đề để xuất DS hoàn chỉnh
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 xl:grid-cols-[320px_minmax(0,1fr)]">
            {{-- CỘT TRÁI: ĐIỂM TRUNG BÌNH --}}
            <div class="app-card p-4 ui-reveal-left">
                <div class="flex h-full flex-col items-center justify-center text-center">
                    <div class="ui-score-ring ui-reveal-scale flex h-36 w-36 items-center justify-center rounded-full"
                        style="--score-deg: {{ min(360, max(0, ((float) $averageScore / 10) * 360)) }}deg;">
                        <div
                            class="flex h-[92px] w-[92px] flex-col items-center justify-center rounded-full bg-white dark:bg-slate-900">
                            <div class="text-[26px] font-extrabold leading-none text-blue-700 dark:text-blue-300">
                                {{ number_format((float) $averageScore, 2) }}
                            </div>
                            <div class="mt-1 text-[10px] font-bold uppercase text-slate-400">
                                / 10
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                            Điểm trung bình
                        </div>
                        <p class="mt-1 max-w-[230px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Tính theo các bài đang hiển thị trong bộ lọc kết quả.
                        </p>
                    </div>
                </div>
            </div>

            {{-- CỘT PHẢI: 2 CỘT x 3 HÀNG --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div
                    class="ui-reveal-right ui-delay-1 ui-hover-lift rounded-[2px] border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Tổng bài
                            </div>
                            <div class="mt-1 text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ number_format($total) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <span class="material-symbols-outlined text-[20px]">assignment</span>
                        </div>
                    </div>
                </div>

                <div
                    class="ui-reveal-right ui-delay-2 ui-hover-lift rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                                Đã chấm
                            </div>
                            <div class="mt-1 text-[20px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ number_format($summary['graded'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[20px]">check_circle</span>
                        </div>
                    </div>
                </div>

                <div
                    class="ui-reveal-right ui-delay-3 ui-hover-lift rounded-[2px] border border-violet-200 bg-violet-50 p-3 dark:border-violet-900 dark:bg-violet-950/40">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-violet-700 dark:text-violet-300">
                                Đã sửa
                            </div>
                            <div class="mt-1 text-[20px] font-extrabold text-violet-700 dark:text-violet-300">
                                {{ number_format($summary['reviewed'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-violet-100 text-violet-700 dark:bg-violet-900/50 dark:text-violet-300">
                            <span class="material-symbols-outlined text-[20px]">edit_note</span>
                        </div>
                    </div>
                </div>

                <div
                    class="ui-reveal-right ui-delay-4 ui-hover-lift rounded-[2px] border border-red-200 bg-red-50 p-3 dark:border-red-900 dark:bg-red-950/40">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-red-700 dark:text-red-300">
                                Kiểm tra
                            </div>
                            <div class="mt-1 text-[20px] font-extrabold text-red-700 dark:text-red-300">
                                {{ number_format($summary['manual_review'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300">
                            <span class="material-symbols-outlined text-[20px]">error</span>
                        </div>
                    </div>
                </div>

                <div
                    class="ui-reveal-right ui-delay-5 ui-hover-lift rounded-[2px] border border-blue-200 bg-blue-50 p-3 dark:border-blue-900 dark:bg-blue-950/40">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-blue-700 dark:text-blue-300">
                                Cao nhất
                            </div>
                            <div class="mt-1 text-[20px] font-extrabold text-blue-700 dark:text-blue-300">
                                {{ number_format((float) $maxScore, 2) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[20px]">trending_up</span>
                        </div>
                    </div>
                </div>

                <div
                    class="ui-reveal-right ui-delay-6 ui-hover-lift rounded-[2px] border border-amber-200 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950/40">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">
                                Thấp nhất
                            </div>
                            <div class="mt-1 text-[20px] font-extrabold text-amber-700 dark:text-amber-300">
                                {{ number_format((float) $minScore, 2) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300">
                            <span class="material-symbols-outlined text-[20px]">trending_down</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-3">
                    <section class="app-card ui-reveal">
                        <div class="app-card-header">
                            <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                <div>
                                    <h2
                                        class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                        <span
                                            class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                            upload_file
                                        </span>
                                        Import danh sách sinh viên theo mã đề
                                    </h2>
                                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Import danh sách chính thức để ghép điểm với MSSV AI đọc được, phát hiện thiếu bài,
                                        bài dư và sai mã đề.
                                    </p>
                                </div>

                                <span
                                    class="inline-flex w-fit rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                    XLSX / XLS / CSV
                                </span>
                            </div>
                        </div>

                        <div class="app-card-body">
                            @if (session('success'))
                                <div
                                    class="mb-3 rounded-[2px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    {{ session('success') }}
                                </div>
                            @endif

                            @if (session('error'))
                                <div
                                    class="mb-3 rounded-[2px] border border-red-200 bg-red-50 px-4 py-3 text-[11px] font-semibold text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                                    {{ session('error') }}
                                </div>
                            @endif

                            @if (session('import_errors') || session('import_warnings'))
                                <div class="mb-3 grid grid-cols-1 gap-3 lg:grid-cols-2">
                                    @if (session('import_errors'))
                                        <div
                                            class="rounded-[2px] border border-red-200 bg-red-50 p-3 text-[11px] text-red-700">
                                            <div class="mb-1 font-bold">Dòng bị bỏ qua</div>

                                            <div class="max-h-[130px] space-y-1 overflow-y-auto">
                                                @foreach (session('import_errors') as $error)
                                                    <div>{{ $error }}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if (session('import_warnings'))
                                        <div
                                            class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-700">
                                            <div class="mb-1 font-bold">Cảnh báo import</div>

                                            <div class="max-h-[130px] space-y-1 overflow-y-auto">
                                                @foreach (session('import_warnings') as $warning)
                                                    <div>{{ $warning }}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <form method="POST" action="{{ route('teacher.results.import-students') }}"
                                enctype="multipart/form-data"
                                class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_260px_220px]">
                                @csrf

                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                    <div>
                                        <label
                                            class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                            Mã đề cần import
                                        </label>

                                        <select name="exam_code_id" class="app-select" required>
                                            <option value="">-- Chọn mã đề --</option>

                                            @foreach ($exams as $exam)
                                                @foreach ($exam->examCodes as $code)
                                                    @php
                                                        $stat = ($studentListStats ?? collect())->get($code->id);
                                                    @endphp

                                                    <option value="{{ $code->id }}">
                                                        {{ $exam->subject_code }} / Mã đề {{ $code->code }}
                                                        @if ($stat)
                                                            - {{ $stat->total_students }} SV
                                                        @endif
                                                    </option>
                                                @endforeach
                                            @endforeach
                                        </select>

                                        @error('exam_code_id')
                                            <div class="mt-1 text-[10px] font-semibold text-red-600">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </div>

                                    <div>
                                        <label
                                            class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                            File danh sách
                                        </label>

                                        <input type="file" name="student_file" accept=".xlsx,.xls,.csv"
                                            class="app-input" required>

                                        @error('student_file')
                                            <div class="mt-1 text-[10px] font-semibold text-red-600">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                    <label
                                        class="flex cursor-pointer items-start gap-2 text-[11px] text-slate-600 dark:text-slate-300">
                                        <input type="checkbox" name="replace_old" value="1"
                                            class="mt-0.5 rounded-[2px] border-slate-300 text-blue-700 focus:ring-blue-500">

                                        <span>
                                            <span class="font-bold text-slate-800 dark:text-slate-100">
                                                Xóa danh sách cũ của mã đề này
                                            </span>
                                            <br>
                                            Nên bật nếu giảng viên import lại file mới hoàn toàn.
                                        </span>
                                    </label>
                                </div>

                                <div class="flex items-end">
                                    <button type="submit" class="app-btn-primary ui-hover-lift w-full">
                                        <span class="material-symbols-outlined text-[15px]">upload</span>
                                        Import danh sách
                                    </button>
                                </div>
                            </form>

                            <div
                                class="mt-3 rounded-[2px] border border-blue-200 bg-blue-50 p-3 text-[11px] leading-5 text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200">
                                <div class="mb-1 font-bold">
                                    File Excel nên có các cột:
                                </div>

                                <div>
                                    Bắt buộc: <strong>MSSV</strong>, <strong>Họ tên</strong>.
                                    Tùy chọn: <strong>STT</strong>, <strong>Lớp</strong>, <strong>Mã đề</strong>.
                                </div>
                            </div>
                        </div>
                    </section>
                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                    filter_alt
                                </span>
                                Bộ lọc kết quả
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Lọc theo kỳ thi, mã đề, đợt chấm, trạng thái hoặc mã số sinh viên.
                            </p>
                        </div>

                        @if ($hasAnyFilter)
                            <a href="{{ route('teacher.results.index') }}"
                                class="inline-flex h-8 w-fit items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <span class="material-symbols-outlined text-[15px]">close</span>
                                Xóa bộ lọc
                            </a>
                        @endif
                    </div>

                    <form method="GET" action="{{ route('teacher.results.index') }}"
                        class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-6">
                        @if (request()->filled('batch_id'))
                            <input type="hidden" name="batch_id" value="{{ request('batch_id') }}">
                        @endif
                        <select name="exam_id" class="app-select">
                            <option value="">Tất cả kỳ thi</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}" @selected((string) $currentFilters['exam_id'] === (string) $exam->id)>
                                    {{ $exam->subject_code }} - {{ $exam->subject_name }}
                                </option>
                            @endforeach
                        </select>

                        <select name="exam_code_id" class="app-select">
                            <option value="">Tất cả mã đề</option>
                            @foreach ($exams as $exam)
                                @foreach ($exam->examCodes as $code)
                                    <option value="{{ $code->id }}" @selected((string) $currentFilters['exam_code_id'] === (string) $code->id)>
                                        {{ $exam->subject_code }} / {{ $code->code }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>

                        <select name="batch_id" class="app-select">
                            <option value="">Tất cả đợt chấm</option>
                            @foreach ($batches as $batch)
                                <option value="{{ $batch->id }}" @selected((string) $currentFilters['batch_id'] === (string) $batch->id)>
                                    #{{ $batch->id }} - {{ $batch->title }}
                                </option>
                            @endforeach
                        </select>

                        <select name="status" class="app-select">
                            <option value="">Tất cả trạng thái</option>
                            <option value="graded" @selected($currentFilters['status'] === 'graded')>Đã chấm</option>
                            <option value="warning" @selected($currentFilters['status'] === 'warning')>Cảnh báo</option>
                            <option value="manual_review" @selected($currentFilters['status'] === 'manual_review')>Cần kiểm tra</option>
                            <option value="reviewed" @selected($currentFilters['status'] === 'reviewed')>Đã hiệu chỉnh</option>
                        </select>

                        <input type="text" name="student_code" value="{{ $currentFilters['student_code'] }}"
                            class="app-input" placeholder="Tìm MSSV / tên / file...">

                        <button type="submit" class="app-btn-primary">
                            <span class="material-symbols-outlined text-[15px]">search</span>
                            Lọc kết quả
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-3">
                    <div class="flex flex-col gap-2 xl:flex-row xl:items-center xl:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                    fact_check
                                </span>
                                Danh sách hoàn chỉnh
                            </h2>

                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Lấy danh sách sinh viên đã import làm gốc, sau đó ghép với bài chấm theo MSSV.
                                Nếu MSSV chưa đọc được, hệ thống sẽ ghép dự phòng theo STT/Số tờ để phát hiện thiếu bài,
                                trùng bài, sai mã đề hoặc bài ngoài danh sách.
                            </p>
                        </div>

                        @if ($selectedCompleteExamCode)
                            <div class="flex flex-wrap gap-2 text-[10px] font-bold">
                                <span
                                    class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                    <span class="material-symbols-outlined text-[13px]">description</span>
                                    {{ $selectedCompleteExamCode->exam->subject_code ?? 'Kỳ thi' }}
                                </span>

                                <span
                                    class="inline-flex items-center gap-1 rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                    Mã đề {{ $selectedCompleteExamCode->code }}
                                </span>
                            </div>
                        @endif
                    </div>

                    @if (!$selectedCompleteExamCode)
                        <div
                            class="rounded-[2px] border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined mt-0.5 text-[16px]">info</span>
                                <div>
                                    <div class="font-bold">Chọn mã đề để xem danh sách hoàn chỉnh</div>
                                    <div>
                                        Vui lòng chọn một mã đề trong bộ lọc phía trên. Hệ thống sẽ dùng danh
                                        sách sinh viên đã import của mã đề đó để ghép với bài đã chấm.
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if ($selectedCompleteExamCode)
                <div class="app-card-body space-y-4">
                    <div class="grid grid-cols-2 gap-2 md:grid-cols-4 xl:grid-cols-8">
                        <div
                            class="ui-reveal-up ui-delay-1 rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[9px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                DS import
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ number_format($completeSummary['total_students'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-2 rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                            <div class="text-[9px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                                Đã khớp
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ number_format($completeSummary['matched'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-3 rounded-[2px] border border-amber-200 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950/40">
                            <div class="text-[9px] font-bold uppercase text-amber-700 dark:text-amber-300">
                                Chưa có bài
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-amber-700 dark:text-amber-300">
                                {{ number_format($completeSummary['missing'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-4 rounded-[2px] border border-orange-200 bg-orange-50 p-3 dark:border-orange-900 dark:bg-orange-950/40">
                            <div class="text-[9px] font-bold uppercase text-orange-700 dark:text-orange-300">
                                Trùng bài
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-orange-700 dark:text-orange-300">
                                {{ number_format($completeSummary['duplicate'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-5 rounded-[2px] border border-red-200 bg-red-50 p-3 dark:border-red-900 dark:bg-red-950/40">
                            <div class="text-[9px] font-bold uppercase text-red-700 dark:text-red-300">
                                Sai mã đề
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-red-700 dark:text-red-300">
                                {{ number_format($completeSummary['mismatch'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-6 rounded-[2px] border border-blue-200 bg-blue-50 p-3 dark:border-blue-900 dark:bg-blue-950/40">
                            <div class="text-[9px] font-bold uppercase text-blue-700 dark:text-blue-300">
                                Cần kiểm tra
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-blue-700 dark:text-blue-300">
                                {{ number_format($completeSummary['warning'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-7 rounded-[2px] border border-violet-200 bg-violet-50 p-3 dark:border-violet-900 dark:bg-violet-950/40">
                            <div class="text-[9px] font-bold uppercase text-violet-700 dark:text-violet-300">
                                Đã sửa
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-violet-700 dark:text-violet-300">
                                {{ number_format($completeSummary['reviewed'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="ui-reveal-up ui-delay-8 rounded-[2px] border border-rose-200 bg-rose-50 p-3 dark:border-rose-900 dark:bg-rose-950/40">
                            <div class="text-[9px] font-bold uppercase text-rose-700 dark:text-rose-300">
                                Bài dư
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-rose-700 dark:text-rose-300">
                                {{ number_format($completeSummary['extra'] ?? 0) }}
                            </div>
                        </div>
                    </div>

                    <div class="hidden lg:block">
                        <div class="w-full overflow-hidden rounded-[2px] border border-slate-200 dark:border-slate-800">
                            <table class="result-table-fixed w-full table-fixed text-left text-[10px]">
                                <colgroup>
                                    <col class="w-[5%]">
                                    <col class="w-[12%]">
                                    <col class="w-[14%]">
                                    <col class="w-[10%]">
                                    <col class="w-[8%]">
                                    <col class="w-[7%]">
                                    <col class="w-[7%]">
                                    <col class="w-[8%]">
                                    <col class="w-[10%]">
                                    <col class="w-[13%]">
                                    <col class="w-[6%]">
                                </colgroup>

                                <thead
                                    class="border-b border-slate-200 bg-slate-50 text-[9px] uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                                    <tr>
                                        <th class="px-2 py-2">STT</th>
                                        <th class="px-2 py-2">MSSV</th>
                                        <th class="px-2 py-2">Họ tên</th>
                                        <th class="px-2 py-2">Ngày sinh</th>
                                        <th class="px-2 py-2">Lớp</th>
                                        <th class="px-2 py-2">Mã đề</th>
                                        <th class="px-2 py-2">Điểm</th>
                                        <th class="px-2 py-2">Đ/S/T</th>
                                        <th class="px-2 py-2">Trạng thái</th>
                                        <th class="px-2 py-2">Ghi chú</th>
                                        <th class="px-2 py-2 text-right">Chi tiết</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse ($completeResults as $row)
                                        @php
                                            $student = $row['student'];
                                            $submission = $row['submission'];
                                            $completeStatus = $row['status'];
                                            $completeLabel = $row['status_label'];
                                            $note = $row['note'];
                                            $matchedBy = $row['matched_by'] ?? null;

                                            $completeBadge = match ($completeStatus) {
                                                'matched' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                                'missing' => 'border-amber-200 bg-amber-50 text-amber-700',
                                                'duplicate' => 'border-orange-200 bg-orange-50 text-orange-700',
                                                'mismatch' => 'border-red-200 bg-red-50 text-red-700',
                                                'warning' => 'border-blue-200 bg-blue-50 text-blue-700',
                                                'reviewed' => 'border-violet-200 bg-violet-50 text-violet-700',
                                                default => 'border-slate-200 bg-slate-50 text-slate-600',
                                            };

                                            $completeRowClass = match ($completeStatus) {
                                                'matched' => 'hover:bg-slate-50 dark:hover:bg-slate-950',
                                                'missing' => 'bg-amber-50/50 dark:bg-amber-950/20',
                                                'duplicate' => 'bg-orange-50/50 dark:bg-orange-950/20',
                                                'mismatch' => 'bg-red-50/60 dark:bg-red-950/20',
                                                'warning' => 'bg-blue-50/50 dark:bg-blue-950/20',
                                                'reviewed' => 'bg-violet-50/50 dark:bg-violet-950/20',
                                                default => 'hover:bg-slate-50 dark:hover:bg-slate-950',
                                            };
                                        @endphp

                                        <tr class="ui-row-reveal {{ $completeRowClass }}"
                                            style="transition-delay: {{ min($loop->index * 30, 360) }}ms;">
                                            <td class="px-2 py-2 font-mono text-slate-500">
                                                {{ $student->sheet_number ?: $loop->iteration }}
                                            </td>

                                            <td class="px-2 py-2 font-semibold text-slate-800 dark:text-slate-100">
                                                <div class="truncate font-mono" title="{{ $student->student_code }}">
                                                    {{ $student->student_code }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 text-slate-600 dark:text-slate-300">
                                                <div class="truncate"
                                                    title="{{ $student->student_name ?: 'Chưa có tên' }}">
                                                    {{ $student->student_name ?: '--' }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 text-slate-600 dark:text-slate-300">
                                                <div class="truncate"
                                                    title="{{ optional($student->date_of_birth)->format('d/m/Y') ?: '--' }}">
                                                    {{ optional($student->date_of_birth)->format('d/m/Y') ?: '--' }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 text-slate-600 dark:text-slate-300">
                                                <div class="truncate" title="{{ $student->class_group ?: '--' }}">
                                                    {{ $student->class_group ?: '--' }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2">
                                                <span
                                                    class="inline-block rounded-[2px] bg-slate-100 px-1.5 py-1 font-mono text-[9px] font-bold dark:bg-slate-800">
                                                    {{ $selectedCompleteExamCode->code }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2">
                                                @if ($submission)
                                                    <span class="font-bold text-blue-700 dark:text-blue-300">
                                                        {{ number_format((float) $submission->score, 2) }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-400">--</span>
                                                @endif
                                            </td>

                                            <td class="px-2 py-2 whitespace-nowrap">
                                                @if ($submission)
                                                    <span class="text-emerald-700 dark:text-emerald-300">
                                                        {{ $submission->correct_count }}
                                                    </span>
                                                    /
                                                    <span class="text-red-700 dark:text-red-300">
                                                        {{ $submission->wrong_count }}
                                                    </span>
                                                    /
                                                    <span class="text-amber-700 dark:text-amber-300">
                                                        {{ $submission->blank_count }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-400">--</span>
                                                @endif
                                            </td>

                                            <td class="px-2 py-2">
                                                <span
                                                    class="inline-flex max-w-full rounded-[2px] border px-1.5 py-1 text-[9px] font-bold {{ $completeBadge }}"
                                                    title="{{ $completeLabel }}">
                                                    <span class="truncate">{{ $completeLabel }}</span>
                                                </span>
                                                @if ($matchedBy === 'sheet_number')
                                                    <div
                                                        class="mt-1 inline-flex max-w-full items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-1.5 py-0.5 text-[8px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                                        <span class="material-symbols-outlined text-[10px]">pin</span>
                                                        <span class="truncate">Ghép STT</span>
                                                    </div>
                                                @elseif ($matchedBy === 'student_code')
                                                    <div
                                                        class="mt-1 inline-flex max-w-full items-center gap-1 rounded-[2px] border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[8px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                        <span class="material-symbols-outlined text-[10px]">badge</span>
                                                        <span class="truncate">Ghép MSSV</span>
                                                    </div>
                                                @endif

                                                @if ($matchedBy === 'sheet_number')
                                                    <div
                                                        class="mt-1 inline-flex max-w-full items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-1.5 py-0.5 text-[8px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                                        <span class="material-symbols-outlined text-[10px]">pin</span>
                                                        <span class="truncate">Ghép STT</span>
                                                    </div>
                                                @elseif ($matchedBy === 'student_code')
                                                    <div
                                                        class="mt-1 inline-flex max-w-full items-center gap-1 rounded-[2px] border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[8px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                        <span class="material-symbols-outlined text-[10px]">badge</span>
                                                        <span class="truncate">Ghép MSSV</span>
                                                    </div>
                                                @endif

                                                @if (($row['submission_count'] ?? 0) > 1)
                                                    <div class="mt-1 truncate text-[8px] font-bold text-orange-700">
                                                        {{ $row['submission_count'] }} bài
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="px-2 py-2 text-slate-600 dark:text-slate-300">
                                                <div class="truncate" title="{{ $note }}">
                                                    {{ $note }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 text-right">
                                                @if ($submission)
                                                    <a href="{{ route('teacher.grading.show', $submission) }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                        title="Xem chi tiết bài chấm">
                                                        <span
                                                            class="material-symbols-outlined text-[14px]">visibility</span>
                                                    </a>
                                                @else
                                                    <span
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-slate-200 bg-slate-50 text-slate-300 dark:border-slate-800 dark:bg-slate-950">
                                                        <span
                                                            class="material-symbols-outlined text-[14px]">visibility_off</span>
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="px-3 py-8 text-center text-slate-500">
                                                Chưa có sinh viên nào trong danh sách import của mã đề này.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-3 lg:hidden">
                        @forelse ($completeResults as $row)
                            @php
                                $student = $row['student'];
                                $submission = $row['submission'];
                                $completeStatus = $row['status'];
                                $completeLabel = $row['status_label'];
                                $matchedBy = $row['matched_by'] ?? null;

                                $mobileCardClass = match ($completeStatus) {
                                    'matched'
                                        => 'border-emerald-200 bg-white dark:border-emerald-900 dark:bg-slate-900',
                                    'missing'
                                        => 'border-amber-200 bg-amber-50/70 dark:border-amber-900 dark:bg-amber-950/20',
                                    'duplicate'
                                        => 'border-orange-200 bg-orange-50/70 dark:border-orange-900 dark:bg-orange-950/20',
                                    'mismatch' => 'border-red-200 bg-red-50/70 dark:border-red-900 dark:bg-red-950/20',
                                    'warning'
                                        => 'border-blue-200 bg-blue-50/70 dark:border-blue-900 dark:bg-blue-950/20',
                                    'reviewed'
                                        => 'border-violet-200 bg-violet-50/70 dark:border-violet-900 dark:bg-violet-950/20',
                                    default => 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900',
                                };
                            @endphp

                            <article class="ui-reveal ui-hover-lift rounded-[2px] border p-3 {{ $mobileCardClass }}"
                                style="transition-delay: {{ min($loop->index * 45, 360) }}ms;">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div
                                            class="font-mono text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                            {{ $student->student_code }}
                                        </div>
                                        <div class="mt-1 truncate text-[11px] text-slate-500">
                                            {{ $student->student_name ?: 'Chưa có tên' }}
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <div class="text-[20px] font-extrabold text-blue-700 dark:text-blue-300">
                                            {{ $submission ? number_format((float) $submission->score, 2) : '--' }}
                                        </div>
                                        <div class="text-[9px] font-bold uppercase text-slate-400">
                                            điểm
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2 text-[10px] font-bold">
                                    <span class="rounded-[2px] bg-slate-100 px-2 py-1 font-mono dark:bg-slate-800">
                                        STT {{ $student->sheet_number ?: '--' }}
                                    </span>

                                    <span class="rounded-[2px] bg-slate-100 px-2 py-1 font-mono dark:bg-slate-800">
                                        {{ optional($student->date_of_birth)->format('d/m/Y') ?: 'Chưa có ngày sinh' }}
                                    </span>

                                    <span class="rounded-[2px] bg-slate-100 px-2 py-1 font-mono dark:bg-slate-800">
                                        Mã {{ $selectedCompleteExamCode->code }}
                                    </span>

                                    <span class="rounded-[2px] border px-2 py-1">
                                        {{ $completeLabel }}
                                    </span>
                                    @if ($matchedBy === 'sheet_number')
                                        <span
                                            class="rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-blue-700">
                                            Ghép theo STT
                                        </span>
                                    @elseif ($matchedBy === 'student_code')
                                        <span
                                            class="rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-emerald-700">
                                            Ghép theo MSSV
                                        </span>
                                    @endif

                                    @if (($row['submission_count'] ?? 0) > 1)
                                        <span
                                            class="rounded-[2px] border border-orange-200 bg-orange-50 px-2 py-1 text-orange-700">
                                            {{ $row['submission_count'] }} bài
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-3 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                                    {{ $row['note'] }}
                                </div>

                                @if ($submission)
                                    <div class="mt-3">
                                        <a href="{{ route('teacher.grading.show', $submission) }}"
                                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                            <span class="material-symbols-outlined text-[14px]">visibility</span>
                                            Xem chi tiết
                                        </a>
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div
                                class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-[11px] text-slate-500">
                                Chưa có sinh viên nào trong danh sách import của mã đề này.
                            </div>
                        @endforelse
                    </div>

                    @if ($extraSubmissions->count() > 0)
                        <div
                            class="rounded-[2px] border border-rose-200 bg-rose-50 p-3 dark:border-rose-900 dark:bg-rose-950/30">
                            <div
                                class="mb-2 flex items-center gap-2 text-[12px] font-bold text-rose-700 dark:text-rose-300">
                                <span class="material-symbols-outlined text-[16px]">person_alert</span>
                                Bài ngoài danh sách import
                            </div>

                            <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                                @foreach ($extraSubmissions as $extraSubmission)
                                    <a href="{{ route('teacher.grading.show', $extraSubmission) }}"
                                        class="ui-hover-lift rounded-[2px] border border-rose-200 bg-white p-2 text-[11px] text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:bg-slate-900 dark:text-rose-300">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="truncate font-mono font-bold">
                                                {{ $extraSubmission->student_code }}
                                            </span>

                                            <span class="shrink-0 font-bold">
                                                {{ number_format((float) $extraSubmission->score, 2) }}
                                            </span>
                                        </div>

                                        <div class="mt-1 truncate text-[10px]">
                                            {{ $extraSubmission->original_filename ?: 'Không có tên file' }}
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">
                                table
                            </span>
                            Bảng điểm tổng hợp
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Bảng này lấy điểm cuối cùng sau khi giảng viên hiệu chỉnh. Các dòng cảnh báo nên được kiểm tra
                            trước khi xuất Excel.
                        </p>
                    </div>



                    <div class="flex flex-wrap gap-2 text-[10px] font-bold">
                        <span
                            class="inline-flex items-center gap-1 rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            OK
                        </span>

                        <span
                            class="inline-flex items-center gap-1 rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 text-amber-700">
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                            Cảnh báo
                        </span>

                        <span
                            class="inline-flex items-center gap-1 rounded-[2px] border border-red-200 bg-red-50 px-2 py-1 text-red-700">
                            <span class="h-2 w-2 rounded-full bg-red-500"></span>
                            Cần kiểm tra
                        </span>

                        <span
                            class="inline-flex items-center gap-1 rounded-[2px] border border-violet-200 bg-violet-50 px-2 py-1 text-violet-700">
                            <span class="h-2 w-2 rounded-full bg-violet-500"></span>
                            Đã sửa
                        </span>
                    </div>
                </div>
            </div>

            <div class="app-card-body">
                <div class="hidden lg:block">
                    <div class="w-full overflow-hidden">
                        <table class="result-table-fixed w-full table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[4%]">
                                <col class="w-[11%]">
                                <col class="w-[10%]">
                                <col class="w-[17%]">
                                <col class="w-[8%]">
                                <col class="w-[7%]">
                                <col class="w-[7%]">
                                <col class="w-[9%]">
                                <col class="w-[10%]">
                                <col class="w-[10%]">
                                <col class="w-[7%]">
                            </colgroup>

                            <thead
                                class="border-b border-slate-200 text-[9px] uppercase text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">STT</th>
                                    <th class="px-2 py-2">MSSV</th>
                                    <th class="px-2 py-2">Họ tên</th>
                                    <th class="px-2 py-2">Kỳ thi</th>
                                    <th class="px-2 py-2">Mã đề</th>
                                    <th class="px-2 py-2">Điểm</th>
                                    <th class="px-2 py-2">Đúng</th>
                                    <th class="px-2 py-2">Sai/Trống</th>
                                    <th class="px-2 py-2">Trạng thái</th>
                                    <th class="px-2 py-2">Thời gian</th>
                                    <th class="px-2 py-2 text-right">Xem</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($results as $index => $result)
                                    @php
                                        $warnings = $decodeWarnings($result->warnings ?? []);
                                        $hasMismatch = collect($warnings)->contains(
                                            fn($warning) => is_array($warning) &&
                                                ($warning['type'] ?? '') === 'exam_code_mismatch',
                                        );
                                        $hasMultiple = (int) ($result->multiple_count ?? 0) > 0;
                                        $hasMissingStudent = collect($warnings)->contains(
                                            fn($warning) => is_array($warning) &&
                                                ($warning['type'] ?? '') === 'missing_student_code',
                                        );

                                        $status = $statusMap[$result->status] ?? [
                                            'label' => $result->status,
                                            'short' => $result->status,
                                            'badge' =>
                                                'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300',
                                            'row' => 'hover:bg-slate-50 dark:hover:bg-slate-950',
                                            'dot' => 'bg-slate-400',
                                        ];

                                        $rowClass = $hasMismatch ? 'bg-red-50/70 dark:bg-red-950/20' : $status['row'];

                                        $orderNumber =
                                            ($results->currentPage() - 1) * $results->perPage() + $loop->iteration;
                                    @endphp

                                    <tr class="ui-row-reveal {{ $rowClass }}"
                                        style="transition-delay: {{ min($loop->index * 35, 350) }}ms;">
                                        <td class="px-2 py-2 font-mono text-slate-500">
                                            {{ $orderNumber }}
                                        </td>

                                        <td class="px-2 py-2 font-semibold text-slate-800 dark:text-slate-100">
                                            <div class="truncate font-mono" title="{{ $result->student_code }}">
                                                {{ $result->student_code }}
                                            </div>

                                            @if ($hasMissingStudent)
                                                <div class="mt-1 truncate text-[8px] font-bold text-amber-700">
                                                    AI chưa đọc
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-2 py-2 text-slate-600 dark:text-slate-300">
                                            <div class="truncate" title="{{ $result->student_name ?: 'Chưa có tên' }}">
                                                {{ $result->student_name ?: '--' }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 text-slate-600 dark:text-slate-300">
                                            <div class="truncate"
                                                title="{{ $result->exam->subject_code }} - {{ $result->exam->subject_name }}">
                                                {{ $result->exam->subject_code }} -
                                                {{ $result->exam->subject_name }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2">
                                            <div class="flex flex-col gap-1">
                                                <span
                                                    class="inline-block w-fit rounded-[2px] bg-slate-100 px-1.5 py-1 font-mono text-[9px] font-bold dark:bg-slate-800">
                                                    {{ $result->examCode->code }}
                                                </span>

                                                @if ($hasMismatch)
                                                    <span
                                                        class="inline-block w-fit rounded-[2px] border border-red-200 bg-red-50 px-1.5 py-1 font-mono text-[8px] font-bold text-red-700"
                                                        title="Mã đề AI đọc khác mã đề đang chấm">
                                                        AI: {{ $result->detected_exam_code ?: '--' }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-2 py-2">
                                            <span class="font-bold text-blue-700 dark:text-blue-300">
                                                {{ number_format((float) $result->score, 2) }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2">
                                            <span class="font-bold text-emerald-700 dark:text-emerald-300">
                                                {{ $result->correct_count }}
                                            </span>
                                            <span class="text-slate-400">/{{ $result->total_questions }}</span>
                                        </td>

                                        <td class="px-2 py-2 whitespace-nowrap">
                                            <span class="text-red-700 dark:text-red-300">
                                                {{ $result->wrong_count }}
                                            </span>
                                            /
                                            <span class="text-amber-700 dark:text-amber-300">
                                                {{ $result->blank_count }}
                                            </span>
                                            /
                                            <span class="text-orange-700 dark:text-orange-300">
                                                {{ $result->multiple_count }}
                                            </span>
                                        </td>

                                        <td class="px-2 py-2">
                                            <span
                                                class="inline-flex max-w-full items-center gap-1 rounded-[2px] border px-1.5 py-1 text-[9px] font-bold {{ $status['badge'] }}"
                                                title="{{ $status['label'] }}">
                                                <span
                                                    class="h-1.5 w-1.5 shrink-0 rounded-full {{ $status['dot'] }}"></span>
                                                <span class="truncate">{{ $status['short'] }}</span>
                                            </span>

                                            @if ($hasMultiple)
                                                <div class="mt-1 truncate text-[8px] font-bold text-orange-700">
                                                    Có tô đôi
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-2 py-2 text-slate-500">
                                            <div class="truncate"
                                                title="{{ optional($result->graded_at)->format('d/m/Y H:i:s') }}">
                                                {{ optional($result->graded_at)->format('d/m H:i') }}
                                            </div>
                                        </td>

                                        <td class="px-2 py-2 text-right">
                                            <a href="{{ route('teacher.grading.show', $result) }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                title="Xem chi tiết bài chấm">
                                                <span class="material-symbols-outlined text-[14px]">visibility</span>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="px-3 py-10 text-center text-slate-500">
                                            Chưa có kết quả nào phù hợp với bộ lọc.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-3 lg:hidden">
                    @forelse ($results as $result)
                        @php
                            $warnings = $decodeWarnings($result->warnings ?? []);
                            $hasMismatch = collect($warnings)->contains(
                                fn($warning) => is_array($warning) && ($warning['type'] ?? '') === 'exam_code_mismatch',
                            );
                            $hasMultiple = (int) ($result->multiple_count ?? 0) > 0;

                            $status = $statusMap[$result->status] ?? [
                                'label' => $result->status,
                                'short' => $result->status,
                                'badge' => 'border-slate-200 bg-slate-50 text-slate-600',
                                'row' => '',
                                'dot' => 'bg-slate-400',
                            ];
                        @endphp

                        <article
                            class="ui-reveal ui-hover-lift rounded-[2px] border p-3 {{ $hasMismatch ? 'border-red-200 bg-red-50/70 dark:border-red-900 dark:bg-red-950/20' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}"
                            style="transition-delay: {{ min($loop->index * 45, 360) }}ms;">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div
                                        class="truncate font-mono text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                        {{ $result->student_code }}
                                    </div>
                                    <div class="mt-1 truncate text-[11px] text-slate-500">
                                        {{ $result->exam->subject_code }} - {{ $result->exam->subject_name }}
                                    </div>
                                </div>

                                <div class="text-right">
                                    <div class="text-[20px] font-extrabold text-blue-700 dark:text-blue-300">
                                        {{ number_format((float) $result->score, 2) }}
                                    </div>
                                    <div class="text-[9px] font-bold uppercase text-slate-400">
                                        điểm
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-2 text-[10px]">
                                <div class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-2 text-emerald-700">
                                    Đúng <strong>{{ $result->correct_count }}</strong>
                                </div>
                                <div class="rounded-[2px] border border-red-200 bg-red-50 p-2 text-red-700">
                                    Sai <strong>{{ $result->wrong_count }}</strong>
                                </div>
                                <div class="rounded-[2px] border border-amber-200 bg-amber-50 p-2 text-amber-700">
                                    Trống <strong>{{ $result->blank_count }}</strong>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-[2px] border px-2 py-1 text-[10px] font-bold {{ $status['badge'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $status['dot'] }}"></span>
                                        {{ $status['label'] }}
                                    </span>

                                    <span
                                        class="rounded-[2px] bg-slate-100 px-2 py-1 font-mono text-[10px] font-bold dark:bg-slate-800">
                                        Mã {{ $result->examCode->code }}
                                    </span>

                                    @if ($hasMismatch)
                                        <span
                                            class="rounded-[2px] border border-red-200 bg-red-50 px-2 py-1 font-mono text-[10px] font-bold text-red-700">
                                            AI {{ $result->detected_exam_code }}
                                        </span>
                                    @endif

                                    @if ($hasMultiple)
                                        <span
                                            class="rounded-[2px] border border-orange-200 bg-orange-50 px-2 py-1 text-[10px] font-bold text-orange-700">
                                            Tô đôi {{ $result->multiple_count }}
                                        </span>
                                    @endif
                                </div>

                                <a href="{{ route('teacher.grading.show', $result) }}"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                                    Xem
                                </a>
                            </div>
                        </article>
                    @empty
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-[11px] text-slate-500">
                            Chưa có kết quả nào phù hợp với bộ lọc.
                        </div>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $results->links() }}
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-amber-600 dark:text-amber-300">
                            report
                        </span>
                        Ghi chú kiểm tra dữ liệu
                    </h2>
                </div>

                <div class="app-card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div
                        class="ui-reveal-up ui-delay-1 ui-hover-lift rounded-[2px] border border-red-200 bg-red-50 p-3 text-[11px] leading-5 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                        <div class="mb-1 font-bold">Bài cần kiểm tra</div>
                        <p>
                            Các bài trạng thái đỏ hoặc có lệch mã đề cần mở chi tiết để kiểm tra ảnh gốc, ảnh đã xử lý và
                            đáp án nhận diện.
                        </p>
                    </div>

                    <div
                        class="ui-reveal-up ui-delay-2 ui-hover-lift rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <div class="mb-1 font-bold">Bài cảnh báo</div>
                        <p>
                            Cảnh báo thường đến từ thiếu MSSV, câu bỏ trống hoặc ảnh có vùng nhận dạng chưa chắc chắn.
                        </p>
                    </div>

                    <div
                        class="ui-reveal-up ui-delay-3 ui-hover-lift rounded-[2px] border border-violet-200 bg-violet-50 p-3 text-[11px] leading-5 text-violet-800 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-200">
                        <div class="mb-1 font-bold">Bài đã hiệu chỉnh</div>
                        <p>
                            Bài đã hiệu chỉnh là điểm cuối cùng sau khi giảng viên sửa MSSV, mã đề, STT hoặc đáp án thủ
                            công.
                        </p>
                    </div>
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                            folder_open
                        </span>
                        Đợt chấm gần đây
                    </h2>
                </div>

                <div class="app-card-body">
                    @if ($batches->count() > 0)
                        <div class="space-y-2">
                            @foreach ($batches->take(6) as $batch)
                                @php
                                    $batchClass = match ($batch->status) {
                                        'completed'
                                            => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                                        'completed_with_warning'
                                            => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                                        'failed'
                                            => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                                        'processing'
                                            => 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300',
                                        default
                                            => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                    };

                                    $batchLabel = match ($batch->status) {
                                        'completed' => 'Hoàn tất',
                                        'completed_with_warning' => 'Có cảnh báo',
                                        'failed' => 'Thất bại',
                                        'processing' => 'Đang xử lý',
                                        default => $batch->status,
                                    };
                                @endphp

                                <a href="{{ route('teacher.results.index', ['batch_id' => $batch->id]) }}"
                                    class="ui-reveal-up ui-hover-lift block rounded-[2px] border p-2 text-[11px] transition hover:brightness-95 {{ $batchClass }}"
                                    style="transition-delay: {{ min($loop->index * 55, 330) }}ms;">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0 truncate font-bold">
                                            {{ $batch->title }}
                                        </div>

                                        <span class="shrink-0 text-[10px] font-bold">
                                            {{ $batchLabel }}
                                        </span>
                                    </div>

                                    <div class="mt-1 text-[10px]">
                                        {{ $batch->processed_files }}/{{ $batch->total_files }} ảnh ·
                                        OK {{ $batch->success_files }} ·
                                        Cảnh báo {{ $batch->warning_files }} ·
                                        Lỗi {{ $batch->error_files }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                            Chưa có đợt chấm nào.
                        </div>
                    @endif
                </div>
            </section>
        </section>
    </div>
@endsection

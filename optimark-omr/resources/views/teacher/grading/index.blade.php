@extends('layouts.app')

@section('page_title', 'Chấm bài')

@section('content')
    @php
        $examOptions = $exams
            ->map(function ($exam) {
                return [
                    'id' => $exam->id,
                    'subject_code' => $exam->subject_code,
                    'subject_name' => $exam->subject_name,
                    'semester' => $exam->semester,
                    'school_year' => $exam->school_year,
                    'question_count' => $exam->question_count,
                    'exam_codes' => $exam->examCodes
                        ->map(function ($code) {
                            return [
                                'id' => $code->id,
                                'code' => $code->code,
                            ];
                        })
                        ->values()
                        ->toArray(),
                    'exam_groups' => $exam->examGroups
                        ->map(function ($group) {
                            return [
                                'id' => $group->id,
                                'group_name' => $group->group_name,
                                'class_code' => $group->class_code,
                                'class_name' => $group->class_name,
                                'exam_code_id' => $group->exam_code_id,
                                'exam_code' => $group->examCode?->code,
                            ];
                        })
                        ->values()
                        ->toArray(),
                ];
            })
            ->values()
            ->toArray();

        $batchItems = isset($batches) ? $batches : collect();

        $totalSubmissions = $submissions->total();
        $latestItems = $submissions->getCollection();

        $decodeWarnings = function ($warnings) {
            if (is_string($warnings)) {
                $decoded = json_decode($warnings, true);
                return is_array($decoded) ? $decoded : [];
            }

            return is_array($warnings) ? $warnings : [];
        };

        $successCount = $latestItems
            ->filter(fn($item) => in_array($item->status, ['graded', 'reviewed'], true))
            ->count();

        $warningCount = $latestItems
            ->filter(function ($item) use ($decodeWarnings) {
                $warnings = $decodeWarnings($item->warnings ?? []);

                return in_array($item->status, ['warning', 'manual_review'], true) ||
                    !empty($warnings) ||
                    (int) ($item->multiple_count ?? 0) > 0;
            })
            ->count();

        $reviewedCount = $latestItems->where('status', 'reviewed')->count();

        $currentFilters = [
            'exam_id' => request('exam_id'),
            'exam_code_id' => request('exam_code_id'),
            'exam_group_id' => request('exam_group_id'),
            'status' => request('status'),
            'student_code' => request('student_code'),
            'batch_id' => request('batch_id'),
        ];

        $selectedBatch = null;

        if (filled($currentFilters['batch_id'])) {
            $selectedBatch = $batchItems->firstWhere('id', (int) $currentFilters['batch_id']);
        }

        $selectedBatchTitle = $selectedBatch
            ? $selectedBatch->title
            : (filled($currentFilters['batch_id'])
                ? 'Đợt #' . $currentFilters['batch_id']
                : null);
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard',
                'url' => route('teacher.dashboard'),
                'icon' => 'home',
            ],
            [
                'label' => 'Chấm bài',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="px-4 py-4">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between ui-reveal">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">auto_awesome</span>
                                AI Grading
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ $totalSubmissions }} bài đã chấm
                            </span>
                        </div>

                        <h1 class="text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            Chấm bài bằng AI
                        </h1>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Upload nhiều ảnh phiếu trả lời OMR, AI nhận dạng đáp án và hệ thống tự tính điểm theo mã đề.
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:min-w-[420px] sm:grid-cols-4">
                        <div
                            class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Tổng bài
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $totalSubmissions }}
                            </div>
                        </div>

                        <div
                            class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                            <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                                Đạt
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ $successCount }}
                            </div>
                        </div>

                        <div
                            class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950/40">
                            <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">
                                Cảnh báo
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-amber-700 dark:text-amber-300">
                                {{ $warningCount }}
                            </div>
                        </div>
                        <div
                            class="rounded-[2px] border border-violet-200 bg-violet-50 p-3 dark:border-violet-900 dark:bg-violet-950/40">
                            <div class="text-[10px] font-bold uppercase text-violet-700 dark:text-violet-300">
                                Đã sửa
                            </div>
                            <div class="mt-1 text-[18px] font-extrabold text-violet-700 dark:text-violet-300">
                                {{ $reviewedCount }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
            <section class="space-y-4">
                <div class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h2
                                    class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                    <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                        upload_file
                                    </span>
                                    Upload phiếu trả lời
                                </h2>
                                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    Chọn kỳ thi, mã đề và một hoặc nhiều ảnh phiếu trả lời. Hệ thống validate trước khi gửi
                                    AI.
                                </p>
                            </div>

                            <button type="button" id="btn-reset-form"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <span class="material-symbols-outlined text-[15px]">restart_alt</span>
                                Làm mới
                            </button>
                        </div>
                    </div>

                    <div class="app-card-body ui-reveal">
                        <form id="grade-form" class="grid grid-cols-1 gap-4 lg:grid-cols-[340px_minmax(0,1fr)]"
                            enctype="multipart/form-data">
                            @csrf

                            <div class="space-y-3">
                                <div>
                                    <label
                                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                        Kỳ thi
                                    </label>

                                    <select id="exam-select" class="app-select" required>
                                        <option value="">-- Chọn kỳ thi --</option>
                                        @foreach ($exams as $exam)
                                            <option value="{{ $exam->id }}">
                                                {{ $exam->subject_code }} - {{ $exam->subject_name }}
                                                ({{ $exam->question_count }} câu)
                                            </option>
                                        @endforeach
                                    </select>

                                    <p id="exam-helper" class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Chọn kỳ thi để tải danh sách mã đề.
                                    </p>
                                </div>

                                <div>
                                    <label
                                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                        Nhóm thi
                                    </label>

                                    <select id="exam-group-select" name="exam_group_id" class="app-select" disabled>
                                        <option value="">-- Không chọn nhóm thi --</option>
                                    </select>

                                    <p id="exam-group-helper" class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Chọn nhóm thi để hệ thống tự lấy mã đề của nhóm.
                                    </p>
                                </div>

                                <div>
                                    <label
                                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                        Mã đề
                                    </label>

                                    <select id="exam-code-select" name="exam_code_id" class="app-select" required disabled>
                                        <option value="">-- Chọn mã đề --</option>
                                    </select>

                                    <p id="exam-code-helper" class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Mã đề phải có đủ đáp án đúng trước khi chấm.
                                    </p>
                                </div>

                                <div id="exam-info-card"
                                    class="hidden rounded-[2px] border border-blue-200 bg-blue-50 p-3 text-[11px] text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200">
                                    <div class="mb-1 flex items-center gap-2 font-bold">
                                        <span class="material-symbols-outlined text-[15px]">info</span>
                                        Thông tin kỳ thi
                                    </div>
                                    <div id="exam-info-text" class="leading-5"></div>
                                </div>
                                <div>
                                    <label
                                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                        Tên đợt chấm
                                    </label>

                                    <input id="batch-title" name="batch_title" type="text" class="app-input"
                                        placeholder="VD: Chấm lần 1 - Mã đề 101">

                                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Nếu bỏ trống, hệ thống tự đặt theo thời gian chấm.
                                    </p>
                                </div>

                                <div>
                                    <label
                                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                        Ghi chú đợt chấm
                                    </label>

                                    <textarea id="batch-note" name="note" rows="3" class="app-input min-h-[76px] resize-none"
                                        placeholder="VD: Ảnh chụp từ phòng B511, kiểm tra kỹ các bài thiếu MSSV."></textarea>
                                </div>

                                <button type="submit" id="btn-grade" class="app-btn-primary w-full ui-hover-lift">
                                    <span class="material-symbols-outlined text-[15px]">play_circle</span>
                                    Bắt đầu chấm bài
                                </button>
                            </div>

                            <div>
                                <label
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Ảnh phiếu trả lời
                                </label>

                                <input id="answer-sheet-image" name="images[]" type="file"
                                    accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="hidden" multiple required>

                                <label for="answer-sheet-image" id="upload-zone"
                                    class="group flex min-h-[230px] cursor-pointer flex-col items-center justify-center rounded-[2px] border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center transition hover:border-blue-400 hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-950 dark:hover:border-blue-700 dark:hover:bg-blue-950/30 ui-hover-lift">
                                    <div
                                        class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-blue-100 text-blue-700 transition group-hover:scale-105 dark:bg-blue-950 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-[30px]">upload_file</span>
                                    </div>

                                    <div class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                        Chọn ảnh phiếu trả lời
                                    </div>

                                    <p class="mt-1 max-w-[360px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                        Có thể chọn nhiều ảnh cùng lúc. Hỗ trợ JPG, JPEG, PNG. Tối đa 50 ảnh/lần, mỗi ảnh
                                        tối đa 10MB.
                                    </p>

                                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                                        <span
                                            class="inline-flex items-center gap-1 rounded-[2px] border border-slate-200 bg-white px-2 py-1 text-[10px] font-semibold text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                                            <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                            Tối đa 50 ảnh
                                        </span>

                                        <span
                                            class="inline-flex items-center gap-1 rounded-[2px] border border-slate-200 bg-white px-2 py-1 text-[10px] font-semibold text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                                            <span class="material-symbols-outlined text-[13px]">image</span>
                                            JPG / PNG
                                        </span>
                                    </div>
                                </label>

                                <div id="selected-file-card"
                                    class="mt-3 hidden rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">

                                    <div id="grade-progress-panel"
                                        class="mt-3 hidden overflow-hidden rounded-[2px] border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div
                                            class="border-b border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950">
                                            <div class="flex items-center justify-between gap-3">
                                                <div>
                                                    <div
                                                        class="flex items-center gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                                        <span
                                                            class="material-symbols-outlined text-[15px] text-blue-700 dark:text-blue-300">
                                                            pending_actions
                                                        </span>
                                                        Tiến trình chấm ảnh
                                                    </div>
                                                    <div id="grade-progress-text"
                                                        class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                                        Chưa bắt đầu.
                                                    </div>
                                                </div>

                                                <div id="grade-progress-percent"
                                                    class="shrink-0 rounded-[2px] border border-slate-200 bg-white px-2 py-1 text-[10px] font-bold text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                                    0%
                                                </div>
                                            </div>

                                            <div
                                                class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                                                <div id="grade-progress-bar"
                                                    class="h-full w-0 rounded-full bg-blue-700 transition-all duration-500 dark:bg-blue-400">
                                                </div>
                                            </div>
                                        </div>

                                        <div id="grade-progress-list"
                                            class="max-h-[260px] divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                                            <span class="material-symbols-outlined text-[20px]">image</span>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div id="selected-file-name"
                                                class="truncate text-[12px] font-bold text-slate-900 dark:text-slate-100">
                                            </div>
                                            <div id="selected-file-meta" class="mt-1 text-[10px] text-slate-500"></div>
                                        </div>

                                        <button type="button" id="btn-clear-file"
                                            class="flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-red-600 dark:hover:bg-slate-800">
                                            <span class="material-symbols-outlined text-[16px]">close</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                <div>
                                    <h2
                                        class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                        <span
                                            class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">
                                            history
                                        </span>
                                        Danh sách bài đã chấm
                                    </h2>
                                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        Lọc và kiểm tra nhanh bài sai mã đề, thiếu MSSV, tô đôi hoặc cần hiệu chỉnh.
                                    </p>
                                </div>
                            </div>
                            @if (filled($currentFilters['batch_id']))
                                <div
                                    class="flex flex-col gap-2 rounded-[2px] border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-start gap-2">
                                        <span class="material-symbols-outlined mt-0.5 text-[15px]">filter_alt</span>

                                        <div class="min-w-0">
                                            <div class="font-bold">
                                                Đang xem bài trong đợt chấm
                                            </div>

                                            <div class="mt-0.5 truncate">
                                                {{ $selectedBatchTitle ?? 'Đợt #' . $currentFilters['batch_id'] }}
                                            </div>
                                        </div>
                                    </div>

                                    <a href="{{ route('teacher.grading.index', request()->except('batch_id')) }}"
                                        class="inline-flex h-7 shrink-0 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-2 text-[10px] font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-[13px]">close</span>
                                        Bỏ lọc đợt
                                    </a>
                                </div>
                            @endif

                            <form method="GET" action="{{ route('teacher.grading.index') }}"
                                class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-6">
                                <select name="exam_id" id="filter-exam-select" class="app-select">
                                    <option value="">Tất cả kỳ thi</option>
                                    @foreach ($exams as $exam)
                                        <option value="{{ $exam->id }}" @selected((string) $currentFilters['exam_id'] === (string) $exam->id)>
                                            {{ $exam->subject_code }} - {{ $exam->subject_name }}
                                        </option>
                                    @endforeach
                                </select>

                                <select name="exam_code_id" id="filter-exam-code-select" class="app-select">
                                    <option value="">Tất cả mã đề</option>
                                    @foreach ($exams as $exam)
                                        @foreach ($exam->examCodes as $code)
                                            <option value="{{ $code->id }}" @selected((string) $currentFilters['exam_code_id'] === (string) $code->id)>
                                                {{ $exam->subject_code }} / {{ $code->code }}
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>

                                <select name="exam_group_id" id="filter-exam-group-select" class="app-select">
                                    <option value="">Tất cả nhóm thi</option>
                                    @foreach ($exams as $exam)
                                        @foreach ($exam->examGroups as $group)
                                            <option value="{{ $group->id }}" @selected((string) $currentFilters['exam_group_id'] === (string) $group->id)>
                                                {{ $exam->subject_code }} / {{ $group->group_name }}
                                                @if ($group->examCode)
                                                    - {{ $group->examCode->code }}
                                                @endif
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>

                                <select name="status" class="app-select">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="graded" @selected($currentFilters['status'] === 'graded')>Đã chấm</option>
                                    <option value="warning" @selected($currentFilters['status'] === 'warning')>Cảnh báo</option>
                                    <option value="manual_review" @selected($currentFilters['status'] === 'manual_review')>Cần kiểm tra</option>
                                    <option value="needs_review" @selected(($currentFilters['status'] ?? '') === 'needs_review')>
                                        Cần kiểm tra / Cảnh báo
                                    </option>
                                    <option value="reviewed" @selected($currentFilters['status'] === 'reviewed')>Đã hiệu chỉnh</option>
                                </select>

                                <input type="text" name="student_code" value="{{ $currentFilters['student_code'] }}"
                                    class="app-input" placeholder="Tìm MSSV / STT / file / mã đề AI...">

                                <div class="flex gap-2">
                                    <button type="submit" class="app-btn-primary flex-1 ui-hover-lift">
                                        <span class="material-symbols-outlined text-[15px]">filter_alt</span>
                                        Lọc
                                    </button>

                                    <a href="{{ route('teacher.grading.index') }}"
                                        class="app-btn-secondary ui-hover-lift">
                                        <span class="material-symbols-outlined text-[15px]">close</span>
                                        Xóa
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="app-card-body ui-reveal">
                        <div class="w-full overflow-hidden">
                            <table class="w-full table-fixed text-left text-[10px]">
                                <colgroup>
                                    <col class="w-[12%]">
                                    <col class="w-[10%]">
                                    <col class="w-[19%]">
                                    <col class="w-[8%]">
                                    <col class="w-[8%]">
                                    <col class="w-[7%]">
                                    <col class="w-[10%]">
                                    <col class="w-[11%]">
                                    <col class="w-[9%]">
                                    <col class="w-[6%]">
                                </colgroup>

                                <thead
                                    class="border-b border-slate-200 text-[9px] uppercase text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                    <tr>
                                        <th class="px-2 py-2">Sinh viên</th>
                                        <th class="px-2 py-2">File</th>
                                        <th class="px-2 py-2">Kỳ thi</th>
                                        <th class="px-2 py-2">Mã chấm</th>
                                        <th class="px-2 py-2">Mã AI</th>
                                        <th class="px-2 py-2">Điểm</th>
                                        <th class="px-2 py-2">Đ/S/T/Đôi</th>
                                        <th class="px-2 py-2">TT</th>
                                        <th class="px-2 py-2">Ngày</th>
                                        <th class="px-2 py-2 text-right">Xem</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse ($submissions as $submission)
                                        @php
                                            $rowWarnings = $submission->warnings ?? [];

                                            if (is_string($rowWarnings)) {
                                                $decodedRowWarnings = json_decode($rowWarnings, true);
                                                $rowWarnings = is_array($decodedRowWarnings) ? $decodedRowWarnings : [];
                                            }

                                            if (!is_array($rowWarnings)) {
                                                $rowWarnings = [];
                                            }

                                            $hasMismatch = collect($rowWarnings)->contains(function ($warning) {
                                                return is_array($warning) &&
                                                    ($warning['type'] ?? '') === 'exam_code_mismatch';
                                            });

                                            $hasMissingStudent = collect($rowWarnings)->contains(function ($warning) {
                                                return is_array($warning) &&
                                                    ($warning['type'] ?? '') === 'missing_student_code';
                                            });

                                            $statusClass = match ($submission->status) {
                                                'graded'
                                                    => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900',
                                                'warning'
                                                    => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
                                                'manual_review'
                                                    => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-900',
                                                'reviewed'
                                                    => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/40 dark:text-violet-300 dark:border-violet-900',
                                                default
                                                    => 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800',
                                            };

                                            $statusLabel = match ($submission->status) {
                                                'graded' => 'OK',
                                                'warning' => 'Cảnh báo',
                                                'manual_review' => 'Kiểm tra',
                                                'reviewed' => 'Đã sửa',
                                                default => $submission->status,
                                            };

                                            $rowClass = match (true) {
                                                $hasMismatch => 'bg-red-50/70 dark:bg-red-950/20',
                                                $submission->status === 'manual_review'
                                                    => 'bg-orange-50/70 dark:bg-orange-950/20',
                                                $submission->status === 'warning'
                                                    => 'bg-amber-50/50 dark:bg-amber-950/20',
                                                $submission->status === 'reviewed'
                                                    => 'bg-violet-50/50 dark:bg-violet-950/20',
                                                default => 'hover:bg-slate-50 dark:hover:bg-slate-950',
                                            };
                                        @endphp

                                        <tr class="ui-row-reveal {{ $rowClass }}"
                                            style="transition-delay: {{ min($loop->index * 35, 350) }}ms;">
                                            <td class="max-w-0 px-2 py-2 font-semibold text-slate-800 dark:text-slate-100">
                                                <div class="block w-full overflow-hidden text-ellipsis whitespace-nowrap font-mono"
                                                    title="{{ $submission->student_code }}">
                                                    {{ $submission->student_code }}
                                                </div>

                                                @if ($submission->sheet_number)
                                                    <div class="mt-1 truncate text-[8px] font-bold text-blue-700 dark:text-blue-300"
                                                        title="STT/Số tờ: {{ $submission->sheet_number }}">
                                                        STT: {{ $submission->sheet_number }}
                                                    </div>
                                                @endif

                                                @if ($hasMissingStudent)
                                                    <div class="mt-1 truncate text-[8px] font-bold text-amber-700"
                                                        title="AI chưa đọc MSSV">
                                                        Thiếu MSSV
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="max-w-0 px-2 py-2 text-slate-600 dark:text-slate-300">
                                                <div class="block w-full overflow-hidden text-ellipsis whitespace-nowrap"
                                                    title="{{ $submission->original_filename }}">
                                                    {{ $submission->original_filename ?: '--' }}
                                                </div>
                                            </td>

                                            <td class="max-w-0 px-2 py-2 text-slate-600 dark:text-slate-300">
                                                <div class="block w-full overflow-hidden text-ellipsis whitespace-nowrap"
                                                    title="{{ $submission->exam->subject_code }} - {{ $submission->exam->subject_name }}">
                                                    {{ $submission->exam->subject_code }} -
                                                    {{ $submission->exam->subject_name }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2">
                                                <span
                                                    class="inline-block max-w-full truncate rounded-[2px] bg-slate-100 px-1.5 py-1 font-mono text-[9px] font-bold dark:bg-slate-800"
                                                    title="{{ $submission->examCode->code }}">
                                                    {{ $submission->examCode->code }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2">
                                                <span
                                                    class="inline-block max-w-full truncate rounded-[2px] border px-1.5 py-1 font-mono text-[9px] font-bold {{ $hasMismatch ? 'border-red-200 bg-red-50 text-red-700' : 'border-slate-200 bg-slate-50 text-slate-600' }}"
                                                    title="{{ $submission->detected_exam_code ?: '--' }}">
                                                    {{ $submission->detected_exam_code ?: '--' }}
                                                </span>

                                                @if ($hasMismatch)
                                                    <div class="mt-1 truncate text-[8px] font-bold text-red-700"
                                                        title="Khác mã đề chọn">
                                                        Lệch mã
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="px-2 py-2 font-bold text-blue-700 dark:text-blue-300">
                                                <div class="truncate">
                                                    {{ $submission->score }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 whitespace-nowrap">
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
                                                /
                                                <span class="text-orange-700 dark:text-orange-300">
                                                    {{ $submission->multiple_count }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2">
                                                <span
                                                    class="inline-block max-w-full truncate rounded-[2px] border px-1.5 py-1 text-[9px] font-bold {{ $statusClass }}"
                                                    title="{{ $statusLabel }}">
                                                    {{ $statusLabel }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2 text-slate-500">
                                                <div class="truncate"
                                                    title="{{ optional($submission->graded_at)->format('d/m/Y H:i') }}">
                                                    {{ optional($submission->graded_at)->format('d/m H:i') }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 text-right">
                                                <a href="{{ route('teacher.grading.show', array_merge(['submission' => $submission->id], request()->query())) }}"
                                                    class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                    title="Xem chi tiết">
                                                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="px-2 py-8 text-center text-slate-500">
                                                Chưa có bài chấm nào.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            {{ $submissions->links() }}
                        </div>
                    </div>
                </div>
            </section>

            <aside class="space-y-4">
                <section class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                fact_check
                            </span>
                            Kết quả vừa chấm
                        </h2>
                    </div>

                    <div class="app-card-body ui-reveal">
                        <div id="grade-empty-state"
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-5 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                            <span class="material-symbols-outlined mb-2 block text-[30px] text-slate-400">
                                assignment
                            </span>
                            Chưa có kết quả. Hãy chọn kỳ thi, mã đề và upload ảnh phiếu trả lời.
                        </div>

                        <div id="grade-result-card" class="hidden space-y-3">
                            <div
                                class="rounded-[2px] border border-blue-200 bg-blue-50 p-4 text-center dark:border-blue-900 dark:bg-blue-950/40">
                                <div class="text-[10px] font-bold uppercase text-blue-600 dark:text-blue-300">
                                    Điểm bài đầu tiên
                                </div>
                                <div id="result-score"
                                    class="mt-1 text-[34px] font-extrabold leading-none text-blue-700 dark:text-blue-300">
                                    --
                                </div>
                            </div>

                            <div class="grid grid-cols-4 gap-2">
                                <div
                                    class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                                    <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                                        Đúng
                                    </div>
                                    <div id="result-correct"
                                        class="mt-1 text-[18px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                        --
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-red-200 bg-red-50 p-3 dark:border-red-900 dark:bg-red-950/40">
                                    <div class="text-[10px] font-bold uppercase text-red-700 dark:text-red-300">
                                        Sai
                                    </div>
                                    <div id="result-wrong"
                                        class="mt-1 text-[18px] font-extrabold text-red-700 dark:text-red-300">
                                        --
                                    </div>
                                </div>

                                <div
                                    class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950/40">
                                    <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">
                                        Trống
                                    </div>
                                    <div id="result-blank"
                                        class="mt-1 text-[18px] font-extrabold text-amber-700 dark:text-amber-300">
                                        --
                                    </div>
                                </div>
                                <div
                                    class="rounded-[2px] border border-orange-200 bg-orange-50 p-3 dark:border-orange-900 dark:bg-orange-950/40">
                                    <div class="text-[10px] font-bold uppercase text-orange-700 dark:text-orange-300">
                                        Tô đôi
                                    </div>
                                    <div id="result-multiple"
                                        class="mt-1 text-[18px] font-extrabold text-orange-700 dark:text-orange-300">
                                        --
                                    </div>
                                </div>
                            </div>

                            <div
                                class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Mã sinh viên
                                </div>
                                <div id="result-student-code"
                                    class="mt-1 font-mono text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                    --
                                </div>
                            </div>
                            <div
                                class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    STT / Số tờ
                                </div>
                                <div id="result-sheet-number"
                                    class="mt-1 font-mono text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                    --
                                </div>
                            </div>

                            <div id="grade-warning-box"
                                class="hidden rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                folder_open
                            </span>
                            Đợt chấm gần đây
                        </h2>
                    </div>

                    <div class="app-card-body ui-reveal">
                        @if ($batchItems->count() > 0)
                            <div class="space-y-2">
                                @foreach ($batchItems as $batch)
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
                                        $isCurrentBatch =
                                            (string) ($currentFilters['batch_id'] ?? '') === (string) $batch->id;
                                    @endphp

                                    <div
                                        class="rounded-[2px] border p-2 text-[11px] transition {{ $batchClass }} {{ $isCurrentBatch ? 'ring-2 ring-blue-500 ring-offset-1 dark:ring-offset-slate-950' : '' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="truncate font-bold" title="{{ $batch->title }}">
                                                    {{ $batch->title }}
                                                </div>

                                                <div class="mt-0.5 truncate text-[10px] opacity-80">
                                                    {{ $batch->exam->subject_code ?? 'Kỳ thi' }}
                                                    @if ($batch->examCode)
                                                        · Mã đề {{ $batch->examCode->code }}
                                                    @endif
                                                </div>
                                            </div>

                                            <span class="shrink-0 text-[10px] font-bold">
                                                {{ $batchLabel }}
                                            </span>
                                        </div>

                                        <div class="mt-2 text-[10px]">
                                            {{ $batch->processed_files }}/{{ $batch->total_files }} ảnh ·
                                            OK {{ $batch->success_files }} ·
                                            Cảnh báo {{ $batch->warning_files }} ·
                                            Lỗi {{ $batch->error_files }}
                                        </div>

                                        @if ($batch->note)
                                            <div class="mt-2 max-h-8 overflow-hidden text-[10px] leading-4 opacity-80"
                                                title="{{ $batch->note }}">
                                        @endif

                                        <div class="mt-2 grid grid-cols-2 gap-2">
                                            <a href="{{ route('teacher.grading.index', array_merge(request()->query(), ['batch_id' => $batch->id])) }}"
                                                class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-current bg-white/60 px-2 text-[10px] font-bold transition hover:bg-white dark:bg-slate-950/40 dark:hover:bg-slate-900">
                                                <span class="material-symbols-outlined text-[13px]">fact_check</span>
                                                Bài chấm
                                            </a>

                                            <a href="{{ route('teacher.results.index', ['batch_id' => $batch->id]) }}"
                                                class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-current bg-white/60 px-2 text-[10px] font-bold transition hover:bg-white dark:bg-slate-950/40 dark:hover:bg-slate-900">
                                                <span class="material-symbols-outlined text-[13px]">leaderboard</span>
                                                Kết quả
                                            </a>
                                        </div>
                                    </div>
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

                <section class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">
                                terminal
                            </span>
                            Log xử lý
                        </h2>
                    </div>

                    <div class="app-card-body ui-reveal">
                        <div id="ai-log"
                            class="h-[250px] overflow-y-auto rounded-[2px] bg-slate-950 p-3 font-mono text-[10px] leading-5 text-slate-200">
                            <div class="text-slate-400">Sẵn sàng chấm bài...</div>
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-amber-600 dark:text-amber-300">
                                lightbulb
                            </span>
                            Hướng dẫn
                        </h2>
                    </div>

                    <div
                        class="app-card-body space-y-3 text-[11px] leading-5 text-slate-600 dark:text-slate-300 ui-reveal">
                        <p>
                            Cần nhập đủ đáp án đúng cho mã đề trước khi chấm bài.
                        </p>

                        <p>
                            Ảnh nên chụp đủ 4 góc phiếu, không quá tối, không bị lóa và không bị cắt mất vùng mã đề.
                        </p>

                        <div
                            class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <div class="mb-1 flex items-center gap-2 font-bold">
                                <span class="material-symbols-outlined text-[15px]">warning</span>
                                Validate chặt
                            </div>
                            <p>
                                Frontend kiểm tra kỳ thi, mã đề, định dạng ảnh, số lượng và dung lượng. Backend vẫn kiểm tra
                                lại bằng FormRequest.
                            </p>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const exams = @json($examOptions);
            const preselectedExamId = @json((string) ($currentFilters['exam_id'] ?? ''));
            const preselectedExamCodeId = @json((string) ($currentFilters['exam_code_id'] ?? ''));
            const preselectedExamGroupId = @json((string) ($currentFilters['exam_group_id'] ?? ''));
            const filterExamSelect = document.getElementById('filter-exam-select');
            const filterExamCodeSelect = document.getElementById('filter-exam-code-select');
            const filterExamGroupSelect = document.getElementById('filter-exam-group-select');
            const initialFilterExamId = @json((string) ($currentFilters['exam_id'] ?? ''));
            const initialFilterExamCodeId = @json((string) ($currentFilters['exam_code_id'] ?? ''));
            const initialFilterExamGroupId = @json((string) ($currentFilters['exam_group_id'] ?? ''));
            const examSelect = document.getElementById('exam-select');
            const examCodeSelect = document.getElementById('exam-code-select');
            const examGroupSelect = document.getElementById('exam-group-select');
            const examHelper = document.getElementById('exam-helper');
            const examCodeHelper = document.getElementById('exam-code-helper');
            const examGroupHelper = document.getElementById('exam-group-helper');
            const examInfoCard = document.getElementById('exam-info-card');
            const examInfoText = document.getElementById('exam-info-text');

            const gradeForm = document.getElementById('grade-form');
            const imageInput = document.getElementById('answer-sheet-image');
            const btnGrade = document.getElementById('btn-grade');
            const btnResetForm = document.getElementById('btn-reset-form');
            const btnClearFile = document.getElementById('btn-clear-file');
            const batchTitleInput = document.getElementById('batch-title');
            const batchNoteInput = document.getElementById('batch-note');

            const selectedFileCard = document.getElementById('selected-file-card');
            const selectedFileName = document.getElementById('selected-file-name');
            const selectedFileMeta = document.getElementById('selected-file-meta');

            const emptyState = document.getElementById('grade-empty-state');
            const resultCard = document.getElementById('grade-result-card');
            const resultStudentCode = document.getElementById('result-student-code');
            const resultSheetNumber = document.getElementById('result-sheet-number');
            const resultScore = document.getElementById('result-score');
            const resultCorrect = document.getElementById('result-correct');
            const resultWrong = document.getElementById('result-wrong');
            const resultBlank = document.getElementById('result-blank');
            const resultMultiple = document.getElementById('result-multiple');
            const warningBox = document.getElementById('grade-warning-box');
            const aiLog = document.getElementById('ai-log');
            const gradeProgressPanel = document.getElementById('grade-progress-panel');
            const gradeProgressText = document.getElementById('grade-progress-text');
            const gradeProgressPercent = document.getElementById('grade-progress-percent');
            const gradeProgressBar = document.getElementById('grade-progress-bar');
            const gradeProgressList = document.getElementById('grade-progress-list');

            function addLog(message, type = 'info') {
                if (!aiLog) return;

                const now = new Date();
                const time = now.toLocaleTimeString('vi-VN', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                });

                const colorClass = {
                    info: 'text-slate-200',
                    success: 'text-emerald-300',
                    warning: 'text-amber-300',
                    error: 'text-red-300',
                    muted: 'text-slate-400',
                } [type] || 'text-slate-200';

                const line = document.createElement('div');
                line.className = colorClass;
                line.textContent = `${time} > ${message}`;

                aiLog.appendChild(line);
                aiLog.scrollTop = aiLog.scrollHeight;
            }

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function setGradeProgress(percent, text) {
                const safePercent = Math.max(0, Math.min(100, Number(percent) || 0));

                if (gradeProgressPanel) {
                    gradeProgressPanel.classList.remove('hidden');
                }

                if (gradeProgressBar) {
                    gradeProgressBar.style.width = `${safePercent}%`;
                }

                if (gradeProgressPercent) {
                    gradeProgressPercent.textContent = `${safePercent}%`;
                }

                if (gradeProgressText && text) {
                    gradeProgressText.textContent = text;
                }
            }

            function resetGradeProgress() {
                if (gradeProgressPanel) {
                    gradeProgressPanel.classList.add('hidden');
                }

                if (gradeProgressText) {
                    gradeProgressText.textContent = 'Chưa bắt đầu.';
                }

                if (gradeProgressPercent) {
                    gradeProgressPercent.textContent = '0%';
                }

                if (gradeProgressBar) {
                    gradeProgressBar.style.width = '0%';
                }

                if (gradeProgressList) {
                    gradeProgressList.innerHTML = '';
                }
            }

            function prepareGradeProgress(files) {
                if (!gradeProgressList) {
                    return;
                }

                gradeProgressPanel.classList.remove('hidden');

                gradeProgressList.innerHTML = files.map((file, index) => {
                    return `
            <div class="flex items-center justify-between gap-3 px-3 py-2 text-[10px]" data-progress-file="${escapeHtml(file.name)}">
                <div class="min-w-0">
                    <div class="truncate font-bold text-slate-800 dark:text-slate-100" title="${escapeHtml(file.name)}">
                        ${index + 1}. ${escapeHtml(file.name)}
                    </div>
                    <div class="mt-0.5 text-slate-500 dark:text-slate-400">
                        ${formatFileSize(file.size)}
                    </div>
                </div>

                <span class="shrink-0 rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 font-bold text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                    Chờ xử lý
                </span>
            </div>
        `;
                }).join('');

                setGradeProgress(5, `Đã chuẩn bị ${files.length} ảnh, sẵn sàng gửi AI Server.`);
            }

            function renderGradeProgressResult(submissions = [], errors = [], batch = null) {
                if (!gradeProgressList) {
                    return;
                }

                const successMap = new Map();

                submissions.forEach((item) => {
                    if (item.original_filename) {
                        successMap.set(String(item.original_filename), item);
                    }
                });

                const errorMap = new Map();

                errors.forEach((item) => {
                    if (item.filename) {
                        errorMap.set(String(item.filename), item);
                    }
                });

                Array.from(gradeProgressList.querySelectorAll('[data-progress-file]')).forEach((row) => {
                    const filename = row.dataset.progressFile;
                    const successItem = successMap.get(filename);
                    const errorItem = errorMap.get(filename);

                    if (successItem) {
                        const isWarning = successItem.status === 'warning' || successItem.status ===
                            'manual_review';

                        row.innerHTML = `
                <div class="min-w-0">
                    <div class="truncate font-bold text-slate-800 dark:text-slate-100" title="${escapeHtml(filename)}">
                        ${escapeHtml(filename)}
                    </div>
                    <div class="mt-0.5 text-slate-500 dark:text-slate-400">
                        MSSV: ${escapeHtml(successItem.student_code || '--')} ·
                        STT: ${escapeHtml(successItem.sheet_number || '--')} ·
                        Điểm: ${escapeHtml(successItem.score ?? '--')}
                    </div>
                </div>

                <a href="/teacher/grading/${successItem.id}?batch_id=${batch ? batch.id : ''}"
                    class="shrink-0 rounded-[2px] border px-2 py-1 font-bold ${isWarning
                        ? 'border-amber-200 bg-amber-50 text-amber-700'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'}">
                    ${isWarning ? 'Cần kiểm tra' : 'Thành công'}
                </a>
            `;

                        return;
                    }

                    if (errorItem) {
                        row.innerHTML = `
                <div class="min-w-0">
                    <div class="truncate font-bold text-red-700" title="${escapeHtml(filename)}">
                        ${escapeHtml(filename)}
                    </div>
                    <div class="mt-0.5 text-red-600">
                        ${escapeHtml(errorItem.message || 'Lỗi xử lý.')}
                    </div>
                </div>

                <span class="shrink-0 rounded-[2px] border border-red-200 bg-red-50 px-2 py-1 font-bold text-red-700">
                    Lỗi
                </span>
            `;

                        return;
                    }

                    row.innerHTML = `
            <div class="min-w-0">
                <div class="truncate font-bold text-slate-800 dark:text-slate-100" title="${escapeHtml(filename)}">
                    ${escapeHtml(filename)}
                </div>
                <div class="mt-0.5 text-slate-500">
                    Server không trả trạng thái riêng cho ảnh này.
                </div>
            </div>

            <span class="shrink-0 rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 font-bold text-slate-500">
                Không rõ
            </span>
        `;
                });

                if (batch) {
                    const total = Number(batch.total_files || 0);
                    const processed = Number(batch.processed_files || 0);
                    const percent = total > 0 ? Math.round((processed / total) * 100) : 100;

                    setGradeProgress(
                        percent,
                        `Đã xử lý ${processed}/${total} ảnh · Thành công ${batch.success_files} · Cảnh báo ${batch.warning_files} · Lỗi ${batch.error_files}`
                    );
                } else {
                    setGradeProgress(100,
                        `Đã xử lý ${submissions.length} bài thành công, ${errors.length} ảnh lỗi.`);
                }
            }

            function formatFileSize(bytes) {
                if (!bytes || bytes <= 0) return '0 KB';

                const mb = bytes / 1024 / 1024;

                if (mb >= 1) {
                    return `${mb.toFixed(2)} MB`;
                }

                return `${(bytes / 1024).toFixed(1)} KB`;
            }

            function resetExamCodes() {
                examCodeSelect.innerHTML = '<option value="">-- Chọn mã đề --</option>';
                examCodeSelect.disabled = true;
                examCodeHelper.textContent = 'Mã đề phải có đủ đáp án đúng trước khi chấm.';
            }

            function resetExamGroups() {
                if (!examGroupSelect) {
                    return;
                }

                examGroupSelect.innerHTML = '<option value="">-- Không chọn nhóm thi --</option>';
                examGroupSelect.disabled = true;

                if (examGroupHelper) {
                    examGroupHelper.textContent = 'Chọn nhóm thi để hệ thống tự lấy mã đề của nhóm.';
                }
            }

            function resetFile() {
                imageInput.value = '';
                selectedFileCard.classList.add('hidden');
                selectedFileName.textContent = '';
                selectedFileMeta.textContent = '';
                resetGradeProgress();
            }

            function resetResult() {
                emptyState.classList.remove('hidden');
                resultCard.classList.add('hidden');
                warningBox.classList.add('hidden');
                warningBox.innerHTML = '';
            }

            function resetForm() {
                gradeForm.reset();
                resetExamCodes();
                resetExamGroups();
                resetFile();
                resetResult();

                examInfoCard.classList.add('hidden');
                examInfoText.innerHTML = '';
                examHelper.textContent = 'Chọn kỳ thi để tải danh sách mã đề.';

                aiLog.innerHTML = '<div class="text-slate-400">Sẵn sàng chấm bài...</div>';
            }

            function validateImageFile(file) {
                const allowedTypes = ['image/jpeg', 'image/png'];

                if (!file) {
                    return 'Vui lòng chọn ảnh phiếu trả lời.';
                }

                if (!allowedTypes.includes(file.type)) {
                    return 'Chỉ hỗ trợ ảnh JPG, JPEG hoặc PNG.';
                }

                if (file.size > 10 * 1024 * 1024) {
                    return 'Ảnh phiếu trả lời không được vượt quá 10MB.';
                }

                return null;
            }

            function loadExamCodesForSelectedExam(selectedExamCodeId = '', selectedExamGroupId = '') {
                resetExamCodes();
                resetExamGroups();

                const exam = exams.find((item) => String(item.id) === String(examSelect.value));

                if (!exam) {
                    examInfoCard.classList.add('hidden');
                    examInfoText.innerHTML = '';
                    examHelper.textContent = 'Chọn kỳ thi để tải danh sách mã đề.';
                    return;
                }

                examHelper.textContent = `Đã chọn ${exam.subject_code} - ${exam.subject_name}.`;

                examInfoCard.classList.remove('hidden');
                examInfoText.innerHTML = `
        <div><strong>Môn:</strong> ${exam.subject_code} - ${exam.subject_name}</div>
        <div><strong>Số câu:</strong> ${exam.question_count}</div>
        <div><strong>Học kỳ:</strong> ${exam.semester || '--'} · <strong>Năm học:</strong> ${exam.school_year || '--'}</div>
    `;

                if (!exam.exam_codes || exam.exam_codes.length === 0) {
                    examCodeHelper.textContent = 'Kỳ thi này chưa có mã đề.';
                    addLog(`Kỳ thi ${exam.subject_code} chưa có mã đề.`, 'warning');
                    return;
                }

                exam.exam_codes.forEach((code) => {
                    const option = document.createElement('option');
                    option.value = code.id;
                    option.textContent = `Mã đề ${code.code}`;

                    if (selectedExamCodeId && String(selectedExamCodeId) === String(code.id)) {
                        option.selected = true;
                    }

                    examCodeSelect.appendChild(option);
                });

                examCodeSelect.disabled = false;
                examCodeHelper.textContent = `Có ${exam.exam_codes.length} mã đề khả dụng.`;
                addLog(`Đã tải ${exam.exam_codes.length} mã đề cho ${exam.subject_code}.`, 'success');

                if (examGroupSelect && Array.isArray(exam.exam_groups) && exam.exam_groups.length > 0) {
                    exam.exam_groups.forEach((group) => {
                        const option = document.createElement('option');
                        option.value = group.id;
                        option.dataset.examCodeId = group.exam_code_id || '';
                        option.textContent = `${group.group_name}${group.class_code ? ' / ' + group.class_code : ''}${group.exam_code ? ' - Mã đề ' + group.exam_code : ''}`;

                        if (selectedExamGroupId && String(selectedExamGroupId) === String(group.id)) {
                            option.selected = true;
                        }

                        examGroupSelect.appendChild(option);
                    });

                    examGroupSelect.disabled = false;
                    examGroupHelper.textContent = `Có ${exam.exam_groups.length} nhóm thi. Chọn nhóm để tự lấy mã đề.`;

                    if (selectedExamGroupId) {
                        applySelectedExamGroup();
                    }
                }
            }

            function applySelectedExamGroup() {
                if (!examGroupSelect || !examGroupSelect.value) {
                    return;
                }

                const selectedOption = examGroupSelect.selectedOptions[0];
                const examCodeId = selectedOption ? selectedOption.dataset.examCodeId : '';

                if (examCodeId) {
                    examCodeSelect.value = examCodeId;
                    examCodeHelper.textContent = 'Mã đề đã được lấy tự động từ nhóm thi.';
                } else {
                    examCodeHelper.textContent = 'Nhóm thi này chưa gắn mã đề.';
                }
            }

            function rebuildFilterExamCodes(selectedExamId = '', selectedExamCodeId = '') {
                if (!filterExamCodeSelect) {
                    return;
                }

                filterExamCodeSelect.innerHTML = '<option value="">Tất cả mã đề</option>';

                const sourceExams = selectedExamId ?
                    exams.filter((exam) => String(exam.id) === String(selectedExamId)) :
                    exams;

                sourceExams.forEach((exam) => {
                    (exam.exam_codes || []).forEach((code) => {
                        const option = document.createElement('option');
                        option.value = code.id;
                        option.textContent = `${exam.subject_code} / ${code.code}`;

                        if (selectedExamCodeId && String(selectedExamCodeId) === String(code.id)) {
                            option.selected = true;
                        }

                        filterExamCodeSelect.appendChild(option);
                    });
                });
            }

            function rebuildFilterExamGroups(selectedExamId = '', selectedExamGroupId = '') {
                if (!filterExamGroupSelect) {
                    return;
                }

                filterExamGroupSelect.innerHTML = '<option value="">Tất cả nhóm thi</option>';

                const sourceExams = selectedExamId ?
                    exams.filter((exam) => String(exam.id) === String(selectedExamId)) :
                    exams;

                sourceExams.forEach((exam) => {
                    (exam.exam_groups || []).forEach((group) => {
                        const option = document.createElement('option');
                        option.value = group.id;
                        option.textContent = `${exam.subject_code} / ${group.group_name}${group.exam_code ? ' - ' + group.exam_code : ''}`;

                        if (selectedExamGroupId && String(selectedExamGroupId) === String(group.id)) {
                            option.selected = true;
                        }

                        filterExamGroupSelect.appendChild(option);
                    });
                });
            }

            if (filterExamSelect && filterExamCodeSelect) {
                rebuildFilterExamCodes(initialFilterExamId, initialFilterExamCodeId);
                rebuildFilterExamGroups(initialFilterExamId, initialFilterExamGroupId);

                filterExamSelect.addEventListener('change', () => {
                    rebuildFilterExamCodes(filterExamSelect.value, '');
                    rebuildFilterExamGroups(filterExamSelect.value, '');
                });
            }

            examSelect.addEventListener('change', () => {
                loadExamCodesForSelectedExam('');
            });

            if (examGroupSelect) {
                examGroupSelect.addEventListener('change', applySelectedExamGroup);
            }

            imageInput.addEventListener('change', () => {
                const files = imageInput.files ? Array.from(imageInput.files) : [];

                if (files.length === 0) {
                    resetFile();
                    return;
                }

                if (files.length > 50) {
                    resetFile();
                    showToast('Quá nhiều ảnh', 'Mỗi lần chỉ nên chấm tối đa 50 ảnh.', 'warning');
                    addLog('Số lượng ảnh vượt quá giới hạn 50.', 'warning');
                    return;
                }

                for (const file of files) {
                    const error = validateImageFile(file);

                    if (error) {
                        resetFile();
                        showToast('Ảnh không hợp lệ', `${file.name}: ${error}`, 'warning');
                        addLog(`${file.name}: ${error}`, 'warning');
                        return;
                    }
                }

                const totalSize = files.reduce((sum, file) => sum + file.size, 0);

                selectedFileCard.classList.remove('hidden');

                if (files.length === 1) {
                    selectedFileName.textContent = files[0].name;
                    selectedFileMeta.textContent =
                        `${formatFileSize(files[0].size)} · ${files[0].type || 'image'}`;
                } else {
                    selectedFileName.textContent = `${files.length} ảnh phiếu trả lời`;
                    selectedFileMeta.textContent = `Tổng dung lượng ${formatFileSize(totalSize)}`;
                }

                addLog(`Đã chọn ${files.length} ảnh phiếu trả lời.`, 'success');
            });

            if (btnClearFile) {
                btnClearFile.addEventListener('click', resetFile);
            }

            if (btnResetForm) {
                btnResetForm.addEventListener('click', resetForm);
            }

            gradeForm.addEventListener('submit', async (event) => {
                event.preventDefault();

                if (!examSelect.value) {
                    showToast('Thiếu kỳ thi', 'Vui lòng chọn kỳ thi cần chấm.', 'warning');
                    addLog('Thiếu kỳ thi.', 'warning');
                    return;
                }

                if (!examCodeSelect.value) {
                    showToast('Thiếu mã đề', 'Vui lòng chọn mã đề của phiếu trả lời.', 'warning');
                    addLog('Thiếu mã đề.', 'warning');
                    return;
                }

                const files = imageInput.files ? Array.from(imageInput.files) : [];

                if (files.length === 0) {
                    showToast('Thiếu ảnh', 'Vui lòng chọn ít nhất một ảnh phiếu trả lời.', 'warning');
                    addLog('Thiếu ảnh phiếu trả lời.', 'warning');
                    return;
                }

                if (files.length > 50) {
                    showToast('Quá nhiều ảnh', 'Mỗi lần chỉ nên chấm tối đa 50 ảnh.', 'warning');
                    addLog('Số lượng ảnh vượt quá giới hạn 50.', 'warning');
                    return;
                }

                for (const file of files) {
                    const fileError = validateImageFile(file);

                    if (fileError) {
                        showToast('Ảnh không hợp lệ', `${file.name}: ${fileError}`, 'warning');
                        addLog(`${file.name}: ${fileError}`, 'warning');
                        return;
                    }
                }

                const formData = new FormData();
                formData.append('exam_code_id', examCodeSelect.value);

                if (examGroupSelect && examGroupSelect.value) {
                    formData.append('exam_group_id', examGroupSelect.value);
                }

                formData.append('batch_title', batchTitleInput ? batchTitleInput.value.trim() : '');
                formData.append('note', batchNoteInput ? batchNoteInput.value.trim() : '');

                files.forEach((file) => {
                    formData.append('images[]', file);
                });
                btnGrade.disabled = true;
                btnGrade.classList.add('opacity-60', 'cursor-not-allowed');

                prepareGradeProgress(files);
                setGradeProgress(12, `Đang gửi ${files.length} ảnh sang AI Server...`);
                addLog(`Bắt đầu gửi ${files.length} ảnh sang AI Server.`, 'info');;

                try {
                    const response = await fetch(@json(route('teacher.grading.store')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const result = await response.json();
                    setGradeProgress(75, 'AI Server đã phản hồi, đang tổng hợp kết quả...');

                    if (!response.ok || result.status !== 'success') {
                        const failedErrors = Array.isArray(result.errors) ? result.errors : [];

                        renderGradeProgressResult([], failedErrors, result.batch || null);
                        setGradeProgress(100, result.message || 'Chấm bài thất bại.');

                        showToast('Chấm bài thất bại', result.message || 'Không thể chấm bài.',
                            'error');
                        addLog(result.message || 'AI Server xử lý thất bại.', 'error');

                        failedErrors.forEach((item) => {
                            addLog(`${item.filename || 'Ảnh'}: ${item.message || 'Lỗi xử lý.'}`,
                                'error');
                        });

                        return;
                    }

                    const submissions = result.submissions || [];
                    const firstSubmission = submissions[0] || null;
                    const batch = result.batch || null;
                    const errors = result.errors || [];
                    renderGradeProgressResult(submissions, errors, batch);

                    if (!firstSubmission) {
                        showToast('Không có bài thành công', 'Không có bài nào được chấm thành công.',
                            'error');
                        addLog('Không có bài nào được chấm thành công.', 'error');
                        return;
                    }

                    emptyState.classList.add('hidden');
                    resultCard.classList.remove('hidden');

                    resultStudentCode.textContent = firstSubmission.student_code || '--';
                    resultScore.textContent = firstSubmission.score ?? '--';
                    if (resultSheetNumber) {
                        resultSheetNumber.textContent = firstSubmission.sheet_number || '--';
                    }
                    resultCorrect.textContent = firstSubmission.correct_count ?? '--';
                    resultWrong.textContent = firstSubmission.wrong_count ?? '--';
                    resultBlank.textContent = firstSubmission.blank_count ?? '--';

                    if (resultMultiple) {
                        resultMultiple.textContent = firstSubmission.multiple_count ?? '--';
                    }

                    const warningSubmissions = submissions.filter((item) => {
                        return item.status === 'warning' || item.status === 'manual_review';
                    });

                    if (warningSubmissions.length > 0 || errors.length > 0) {
                        warningBox.classList.remove('hidden');

                        const warningHtml = warningSubmissions
                            .slice(0, 5)
                            .map((item) => {
                                return `<div>${item.original_filename || item.student_code}: cần kiểm tra lại (${item.status}).</div>`;
                            })
                            .join('');

                        const errorHtml = errors
                            .slice(0, 5)
                            .map((item) => {
                                return `<div>${item.filename || 'Ảnh'}: ${item.message || 'Lỗi xử lý.'}</div>`;
                            })
                            .join('');

                        warningBox.innerHTML = `
                            <div class="mb-1 font-bold">Có cảnh báo trong đợt chấm</div>
                            ${warningHtml}
                            ${errorHtml}
                        `;
                    } else {
                        warningBox.classList.add('hidden');
                        warningBox.innerHTML = '';
                    }

                    if (batch) {
                        addLog(
                            `Batch #${batch.id}: ${batch.processed_files}/${batch.total_files} ảnh. Thành công: ${batch.success_files}, cảnh báo: ${batch.warning_files}, lỗi: ${batch.error_files}.`,
                            batch.error_files > 0 || batch.warning_files > 0 ? 'warning' : 'success'
                        );
                    }

                    submissions.forEach((item) => {
                        addLog(
                            `${item.original_filename || item.student_code}: điểm ${item.score}, trạng thái ${item.status}.`,
                            item.status === 'graded' ? 'success' : 'warning'
                        );
                    });

                    errors.forEach((item) => {
                        addLog(`${item.filename || 'Ảnh'}: ${item.message || 'Lỗi xử lý.'}`,
                            'error');
                    });

                    showToast(
                        'Đã xử lý đợt chấm',
                        result.message || `Đã xử lý ${submissions.length} bài thành công.`,
                        batch && (batch.error_files > 0 || batch.warning_files > 0) ? 'warning' :
                        'success',
                        8000
                    );

                    setTimeout(() => {
                        window.location.reload();
                    }, 3600);
                } catch (error) {
                    showToast('Lỗi kết nối', 'Không thể kết nối AI Server.', 'error');
                    addLog('Không thể kết nối AI Server.', 'error');
                } finally {
                    btnGrade.disabled = false;
                    btnGrade.classList.remove('opacity-60', 'cursor-not-allowed');
                }
            });

            resetExamCodes();
            resetExamGroups();

            let initialExamId = preselectedExamId;
            let initialExamCodeId = preselectedExamCodeId;
            let initialExamGroupId = preselectedExamGroupId;

            if (!initialExamId && initialExamGroupId) {
                const matchedExam = exams.find((exam) => {
                    return (exam.exam_groups || []).some((group) => String(group.id) === String(
                        initialExamGroupId));
                });

                if (matchedExam) {
                    initialExamId = String(matchedExam.id);
                }
            }

            if (!initialExamId && initialExamCodeId) {
                const matchedExam = exams.find((exam) => {
                    return (exam.exam_codes || []).some((code) => String(code.id) === String(
                        initialExamCodeId));
                });

                if (matchedExam) {
                    initialExamId = String(matchedExam.id);
                }
            }

            if (initialExamId) {
                examSelect.value = initialExamId;
                loadExamCodesForSelectedExam(initialExamCodeId, initialExamGroupId);
            }
        });
    </script>
@endsection

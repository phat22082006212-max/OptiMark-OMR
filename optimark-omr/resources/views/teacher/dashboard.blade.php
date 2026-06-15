@extends('layouts.app')

@section('page_title', 'Dashboard giảng viên')

@section('content')
    @php
        $statusSummary = $statusSummary ?? [
            'graded' => 0,
            'warning' => 0,
            'manual_review' => 0,
            'reviewed' => 0,
        ];

        $scoreSummary = $scoreSummary ?? [
            'average' => 0,
            'max' => 0,
            'min' => 0,
            'warning_rate' => 0,
            'reviewed_rate' => 0,
        ];

        $activitySummary = $activitySummary ?? [
            'today_submissions' => 0,
            'this_week_submissions' => 0,
        ];

        $dailyStats = collect($dailyStats ?? []);
        $scoreBuckets = collect($scoreBuckets ?? []);

        $statusMap = [
            'graded' => [
                'label' => 'Đã chấm',
                'class' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                'icon' => 'check_circle',
            ],
            'warning' => [
                'label' => 'Cảnh báo',
                'class' =>
                    'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                'icon' => 'warning',
            ],
            'manual_review' => [
                'label' => 'Cần kiểm tra',
                'class' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                'icon' => 'priority_high',
            ],
            'reviewed' => [
                'label' => 'Đã hiệu chỉnh',
                'class' =>
                    'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300',
                'icon' => 'edit_note',
            ],
            'completed' => [
                'label' => 'Hoàn tất',
                'class' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
            ],
            'completed_with_warning' => [
                'label' => 'Có cảnh báo',
                'class' =>
                    'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
            ],
            'failed' => [
                'label' => 'Thất bại',
                'class' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
            ],
            'processing' => [
                'label' => 'Đang xử lý',
                'class' =>
                    'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300',
            ],
        ];
    @endphp

    <div class="space-y-4">
        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-blue-100 opacity-60 blur-2xl dark:bg-blue-900/40"></div>

                <div class="relative flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">dashboard</span>
                                Teacher Dashboard
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ now()->format('d/m/Y H:i') }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-violet-200 bg-violet-50 px-2 py-1 text-[10px] font-bold text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                                @if (($range ?? '7d') === '30d')
                                    30 ngày gần nhất
                                @elseif (($range ?? '7d') === 'all')
                                    Toàn bộ dữ liệu
                                @else
                                    7 ngày gần nhất
                                @endif
                            </span>
                        </div>

                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">
                            Tổng quan chấm bài OMR
                        </h1>

                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Theo dõi kỳ thi, đợt chấm, bài cần kiểm tra và kết quả mới nhất theo phạm vi
                            @if (($range ?? '7d') === '30d')
                                30 ngày gần nhất.
                            @elseif (($range ?? '7d') === 'all')
                                toàn bộ dữ liệu.
                            @else
                                7 ngày gần nhất.
                            @endif
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col gap-2 xl:items-end">
                        <div
                            class="flex w-fit flex-wrap gap-1 rounded-[2px] border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-950">
                            <a href="{{ route('teacher.dashboard', ['range' => '7d']) }}"
                                class="inline-flex h-7 items-center rounded-[2px] px-2 text-[10px] font-bold transition
                        {{ ($range ?? '7d') === '7d'
                            ? 'bg-blue-700 text-white'
                            : 'text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-900' }}">
                                7 ngày
                            </a>

                            <a href="{{ route('teacher.dashboard', ['range' => '30d']) }}"
                                class="inline-flex h-7 items-center rounded-[2px] px-2 text-[10px] font-bold transition
                        {{ ($range ?? '7d') === '30d'
                            ? 'bg-blue-700 text-white'
                            : 'text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-900' }}">
                                30 ngày
                            </a>

                            <a href="{{ route('teacher.dashboard', ['range' => 'all']) }}"
                                class="inline-flex h-7 items-center rounded-[2px] px-2 text-[10px] font-bold transition
                        {{ ($range ?? '7d') === 'all'
                            ? 'bg-blue-700 text-white'
                            : 'text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-900' }}">
                                Tất cả
                            </a>
                        </div>

                        <div class="flex flex-wrap gap-2 xl:justify-end">
                            <a href="{{ route('teacher.exams.create') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                                <span class="material-symbols-outlined text-[15px]">add_circle</span>
                                Tạo kỳ thi
                            </a>

                            <a href="{{ route('teacher.grading.index') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-emerald-300 bg-white px-3 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-[15px]">document_scanner</span>
                                Chấm bài
                            </a>

                            <a href="{{ route('teacher.results.index') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[15px]">leaderboard</span>
                                Kết quả
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('teacher.exams.index') }}"
                class="app-card block p-4 transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-sm ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tổng kỳ thi
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalExams ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">assignment</span>
                    </div>
                </div>

                <div class="mt-3 text-[10px] text-slate-500 dark:text-slate-400">
                    Kỳ thi đã tạo trong hệ thống.
                </div>
            </a>

            <a href="{{ route('teacher.grading.index') }}"
                class="app-card block p-4 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-sm ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tổng bài đã chấm
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalSubmissions ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="material-symbols-outlined text-[22px]">fact_check</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Hôm nay</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">
                        {{ number_format($activitySummary['today_submissions'] ?? 0) }}
                    </span>
                </div>
            </a>

            <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                class="app-card block p-4 transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-sm ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Cần kiểm tra
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-amber-700 dark:text-amber-300">
                            {{ number_format($needReviewCount ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        <span class="material-symbols-outlined text-[22px]">warning</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Tỉ lệ cảnh báo</span>
                    <span class="font-bold text-amber-700 dark:text-amber-300">
                        {{ $scoreSummary['warning_rate'] ?? 0 }}%
                    </span>
                </div>
            </a>

            <a href="{{ route('teacher.grading.index', ['status' => 'reviewed']) }}"
                class="app-card block p-4 transition hover:-translate-y-0.5 hover:border-violet-300 hover:shadow-sm ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Đã hiệu chỉnh
                        </div>
                        <div class="mt-2 text-[26px] font-extrabold text-violet-700 dark:text-violet-300">
                            {{ number_format($reviewedCount ?? 0) }}
                        </div>
                    </div>

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-[2px] border border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                        <span class="material-symbols-outlined text-[22px]">edit_note</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Tỉ lệ đã sửa</span>
                    <span class="font-bold text-violet-700 dark:text-violet-300">
                        {{ $scoreSummary['reviewed_rate'] ?? 0 }}%
                    </span>
                </div>
            </a>
        </section>
        <section class="grid grid-cols-1 gap-3 lg:grid-cols-3">
            @if (($needReviewCount ?? 0) > 0)
                <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                    class="app-card block border-amber-200 bg-amber-50 p-4 transition hover:-translate-y-0.5 hover:border-amber-300 hover:bg-amber-100 hover:shadow-sm dark:border-amber-900 dark:bg-amber-950/30 dark:hover:bg-amber-950/50 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div
                                class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-amber-700 dark:text-amber-300">
                                <span class="material-symbols-outlined text-[16px]">priority_high</span>
                                Cần xử lý
                            </div>

                            <div class="mt-2 text-[24px] font-extrabold text-amber-800 dark:text-amber-200">
                                {{ number_format($needReviewCount) }}
                            </div>

                            <p class="mt-1 text-[10px] leading-5 text-amber-700 dark:text-amber-300">
                                Bài cảnh báo, tô đôi, thiếu MSSV hoặc sai mã đề cần kiểm tra trước khi xuất điểm.
                            </p>
                        </div>

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] border border-amber-200 bg-white/70 text-amber-700 dark:border-amber-900 dark:bg-slate-950/40 dark:text-amber-300">
                            <span class="material-symbols-outlined text-[22px]">warning</span>
                        </div>
                    </div>

                    <div
                        class="mt-3 inline-flex h-7 items-center justify-center gap-1 rounded-[2px] bg-amber-700 px-2 text-[10px] font-semibold text-white">
                        <span class="material-symbols-outlined text-[13px]">fact_check</span>
                        Xem bài cần kiểm tra
                    </div>
                </a>
            @else
                <a href="{{ route('teacher.results.index') }}"
                    class="app-card block border-emerald-200 bg-emerald-50 p-4 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-100 hover:shadow-sm dark:border-emerald-900 dark:bg-emerald-950/30 dark:hover:bg-emerald-950/50 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div
                                class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-[16px]">verified</span>
                                Dữ liệu ổn
                            </div>

                            <div class="mt-2 text-[24px] font-extrabold text-emerald-800 dark:text-emerald-200">
                                0
                            </div>

                            <p class="mt-1 text-[10px] leading-5 text-emerald-700 dark:text-emerald-300">
                                Không còn bài cần kiểm tra trong phạm vi đang chọn. Có thể xem hoặc xuất kết quả.
                            </p>
                        </div>

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] border border-emerald-200 bg-white/70 text-emerald-700 dark:border-emerald-900 dark:bg-slate-950/40 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[22px]">check_circle</span>
                        </div>
                    </div>

                    <div
                        class="mt-3 inline-flex h-7 items-center justify-center gap-1 rounded-[2px] bg-emerald-700 px-2 text-[10px] font-semibold text-white">
                        <span class="material-symbols-outlined text-[13px]">leaderboard</span>
                        Xem kết quả
                    </div>
                </a>
            @endif

            <a href="{{ route('teacher.grading.index') }}"
                class="app-card block p-4 transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-sm ui-reveal">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            @if (($range ?? '7d') === '30d')
                                Bài trong 30 ngày
                            @elseif (($range ?? '7d') === 'all')
                                Tổng bài trong hệ thống
                            @else
                                Bài trong 7 ngày
                            @endif
                        </div>

                        <div class="mt-2 text-[24px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalSubmissions ?? 0) }}
                        </div>

                        <p class="mt-1 text-[10px] leading-5 text-slate-500 dark:text-slate-400">
                            @if (($range ?? '7d') === '30d')
                                Số bài đã được chấm trong 30 ngày gần nhất.
                            @elseif (($range ?? '7d') === 'all')
                                Tổng số bài đã được chấm của giảng viên.
                            @else
                                Số bài đã được chấm trong 7 ngày gần nhất.
                            @endif
                        </p>
                    </div>

                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] border border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">calendar_month</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                    <span>Hôm nay</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">
                        {{ number_format($activitySummary['today_submissions'] ?? 0) }}
                    </span>
                </div>
            </a>

            @php
                $attentionCount = ($attentionExams ?? collect())->count();
                $topAttention = ($attentionExams ?? collect())->first();
                $topExam = $topAttention?->exam;
                $topNeedReview = $topAttention ? (int) $topAttention->need_review_count : 0;
                $topTotal = $topAttention ? max(1, (int) $topAttention->total_submissions) : 1;
                $topPercent = $topAttention ? round(($topNeedReview / $topTotal) * 100, 1) : 0;
            @endphp

            @if ($attentionCount > 0)
                <a href="{{ route('teacher.grading.index', ['exam_id' => $topAttention->exam_id, 'status' => 'needs_review']) }}"
                    class="app-card block border-red-200 bg-red-50 p-4 transition hover:-translate-y-0.5 hover:border-red-300 hover:bg-red-100 hover:shadow-sm dark:border-red-900 dark:bg-red-950/30 dark:hover:bg-red-950/50 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div
                                class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-red-700 dark:text-red-300">
                                <span class="material-symbols-outlined text-[16px]">report</span>
                                Kỳ thi cần chú ý
                            </div>

                            <div class="mt-2 text-[24px] font-extrabold text-red-800 dark:text-red-200">
                                {{ number_format($attentionCount) }}
                            </div>

                            <div class="mt-1 truncate text-[10px] font-bold text-red-800 dark:text-red-200"
                                title="{{ $topExam->subject_code ?? '--' }} - {{ $topExam->subject_name ?? '--' }}">
                                {{ $topExam->subject_code ?? '--' }} · {{ $topNeedReview }} bài cần kiểm tra
                            </div>

                            <div class="mt-2">
                                <div
                                    class="mb-1 flex items-center justify-between text-[9px] text-red-700 dark:text-red-300">
                                    <span>Tỉ lệ cần kiểm tra</span>
                                    <span class="font-mono font-bold">{{ $topPercent }}%</span>
                                </div>

                                <div class="h-1.5 overflow-hidden rounded-[2px] bg-white/70 dark:bg-slate-950/50">
                                    <div class="h-full bg-red-700 dark:bg-red-400"
                                        style="width: {{ min(100, $topPercent) }}%;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] border border-red-200 bg-white/70 text-red-700 dark:border-red-900 dark:bg-slate-950/40 dark:text-red-300">
                            <span class="material-symbols-outlined text-[22px]">priority_high</span>
                        </div>
                    </div>
                </a>
            @else
                <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                    class="app-card block border-emerald-200 bg-emerald-50 p-4 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-100 hover:shadow-sm dark:border-emerald-900 dark:bg-emerald-950/30 dark:hover:bg-emerald-950/50 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div
                                class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                                <span class="material-symbols-outlined text-[16px]">report</span>
                                Kỳ thi cần chú ý
                            </div>

                            <div class="mt-2 text-[24px] font-extrabold text-emerald-800 dark:text-emerald-200">
                                0
                            </div>

                            <p class="mt-1 text-[10px] leading-5 text-emerald-700 dark:text-emerald-300">
                                Không có kỳ thi nào có nhiều bài cảnh báo trong phạm vi đang chọn.
                            </p>
                        </div>

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] border border-emerald-200 bg-white/70 text-emerald-700 dark:border-emerald-900 dark:bg-slate-950/40 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[22px]">verified</span>
                        </div>
                    </div>
                </a>
            @endif
        </section>

        <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8 2xl:col-span-9">
                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h2
                                    class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                    <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                        monitoring
                                    </span>
                                    Hoạt động chấm bài
                                </h2>

                                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    @if (($range ?? '7d') === '30d')
                                        Theo dõi số bài đã chấm, bài cảnh báo và bài đã hiệu chỉnh trong 30 ngày gần nhất.
                                    @elseif (($range ?? '7d') === 'all')
                                        Theo dõi số bài đã chấm, bài cảnh báo và bài đã hiệu chỉnh trong 30 ngày gần nhất để
                                        biểu đồ dễ đọc.
                                    @else
                                        Theo dõi số bài đã chấm, bài cảnh báo và bài đã hiệu chỉnh trong 7 ngày gần nhất.
                                    @endif
                                </p>
                            </div>

                            <div
                                class="w-fit rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                @if (($range ?? '7d') === '30d')
                                    Biểu đồ 30 ngày
                                @elseif (($range ?? '7d') === 'all')
                                    Biểu đồ 30 ngày gần nhất
                                @else
                                    Biểu đồ 7 ngày
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="app-card-body">
                        <div class="h-[320px]">
                            <canvas id="dailySubmissionsChart"></canvas>
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2
                                    class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                    <span class="material-symbols-outlined text-[17px] text-amber-600 dark:text-amber-300">
                                        priority_high
                                    </span>
                                    Bài cần kiểm tra
                                </h2>
                                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    Ưu tiên kiểm tra bài có cảnh báo, tô đôi, thiếu MSSV hoặc sai mã đề.
                                </p>
                            </div>

                            <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                                class="inline-flex h-7 shrink-0 items-center justify-center gap-1 rounded-[2px] border border-amber-300 bg-white px-2 text-[10px] font-semibold text-amber-700 transition hover:bg-amber-50 dark:border-amber-900 dark:bg-slate-900 dark:text-amber-300">
                                Xem thêm
                                <span class="material-symbols-outlined text-[13px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>

                    <div class="app-card-body overflow-hidden">
                        @if (($needReviewSubmissions ?? collect())->count() > 0)
                            <table class="w-full table-fixed text-left text-[10px]">
                                <colgroup>
                                    <col class="w-[28%]">
                                    <col class="w-[25%]">
                                    <col class="w-[12%]">
                                    <col class="w-[10%]">
                                    <col class="w-[17%]">
                                    <col class="w-[8%]">
                                </colgroup>

                                <thead
                                    class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                    <tr>
                                        <th class="px-2 py-2">Bài</th>
                                        <th class="px-2 py-2">Kỳ thi</th>
                                        <th class="px-2 py-2">Mã</th>
                                        <th class="px-2 py-2">Điểm</th>
                                        <th class="px-2 py-2">TT</th>
                                        <th class="px-2 py-2 text-right">Xem</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($needReviewSubmissions as $submission)
                                        @php
                                            $statusInfo = $statusMap[$submission->status] ?? [
                                                'label' => $submission->status,
                                                'class' =>
                                                    'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                            ];
                                        @endphp

                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                            <td class="px-2 py-2 align-top">
                                                <div class="truncate font-mono font-bold text-slate-900 dark:text-slate-100"
                                                    title="{{ $submission->student_code }}">
                                                    {{ $submission->student_code }}
                                                </div>

                                                <div class="mt-0.5 truncate text-[9px] text-slate-500"
                                                    title="{{ $submission->original_filename }}">
                                                    {{ $submission->original_filename ?: '--' }}
                                                </div>

                                                @if ($submission->sheet_number)
                                                    <div
                                                        class="mt-0.5 text-[8px] font-bold text-blue-700 dark:text-blue-300">
                                                        STT {{ $submission->sheet_number }}
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="px-2 py-2 align-top">
                                                <div class="truncate font-bold text-slate-800 dark:text-slate-100"
                                                    title="{{ $submission->exam->subject_code ?? '--' }}">
                                                    {{ $submission->exam->subject_code ?? '--' }}
                                                </div>

                                                <div class="mt-0.5 truncate text-[9px] text-slate-500"
                                                    title="{{ $submission->exam->subject_name ?? '--' }}">
                                                    {{ $submission->exam->subject_name ?? '--' }}
                                                </div>
                                            </td>

                                            <td
                                                class="px-2 py-2 align-top font-mono font-bold text-slate-700 dark:text-slate-200">
                                                <div class="truncate" title="{{ $submission->examCode->code ?? '--' }}">
                                                    {{ $submission->examCode->code ?? '--' }}
                                                </div>
                                            </td>

                                            <td class="px-2 py-2 align-top font-bold text-blue-700 dark:text-blue-300">
                                                {{ number_format((float) $submission->score, 1) }}
                                            </td>

                                            <td class="px-2 py-2 align-top">
                                                <span
                                                    class="inline-flex max-w-full truncate rounded-[2px] border px-1.5 py-1 text-[9px] font-bold {{ $statusInfo['class'] }}"
                                                    title="{{ $statusInfo['label'] }}">
                                                    {{ $statusInfo['label'] }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2 text-right align-top">
                                                <a href="{{ route('teacher.grading.show', $submission) }}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div
                                class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-4 text-[11px] text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Không có bài cần kiểm tra. Dữ liệu hiện tại có thể xuất kết quả hoặc tiếp tục chấm bài mới.
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="space-y-4 lg:col-span-4 2xl:col-span-3">
                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                analytics
                            </span>
                            Tổng quan kết quả
                        </h2>
                    </div>

                    <div class="app-card-body space-y-3">
                        <div class="grid grid-cols-3 gap-2">
                            <div
                                class="rounded-[2px] border border-blue-200 bg-blue-50 p-3 dark:border-blue-900 dark:bg-blue-950/40">
                                <div class="text-[9px] font-bold uppercase text-blue-700 dark:text-blue-300">
                                    Trung bình
                                </div>
                                <div class="mt-1 text-[18px] font-extrabold text-blue-700 dark:text-blue-300">
                                    {{ number_format((float) ($scoreSummary['average'] ?? 0), 2) }}
                                </div>
                            </div>

                            <div
                                class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                                <div class="text-[9px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                                    Cao nhất
                                </div>
                                <div class="mt-1 text-[18px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                    {{ number_format((float) ($scoreSummary['max'] ?? 0), 2) }}
                                </div>
                            </div>

                            <div
                                class="rounded-[2px] border border-red-200 bg-red-50 p-3 dark:border-red-900 dark:bg-red-950/40">
                                <div class="text-[9px] font-bold uppercase text-red-700 dark:text-red-300">
                                    Thấp nhất
                                </div>
                                <div class="mt-1 text-[18px] font-extrabold text-red-700 dark:text-red-300">
                                    {{ number_format((float) ($scoreSummary['min'] ?? 0), 2) }}
                                </div>
                            </div>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                    Cơ cấu trạng thái
                                </div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                    {{ number_format($totalSubmissions ?? 0) }} bài
                                </div>
                            </div>

                            <div class="h-[220px]">
                                <canvas id="submissionStatusChart"></canvas>
                            </div>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                    Phân bố điểm
                                </div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                    Thang 10
                                </div>
                            </div>

                            <div class="h-[220px]">
                                <canvas id="scoreDistributionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                bolt
                            </span>
                            Thao tác nhanh
                        </h2>
                    </div>

                    <div class="app-card-body space-y-2">
                        <a href="{{ route('teacher.exams.create') }}"
                            class="flex items-center justify-between rounded-[2px] border border-blue-200 bg-blue-50 p-3 text-blue-700 transition hover:bg-blue-100 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                            <span class="flex items-center gap-2 text-[11px] font-bold">
                                <span class="material-symbols-outlined text-[17px]">add_circle</span>
                                Tạo kỳ thi mới
                            </span>
                            <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                        </a>

                        <a href="{{ route('teacher.grading.index') }}"
                            class="flex items-center justify-between rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <span class="flex items-center gap-2 text-[11px] font-bold">
                                <span class="material-symbols-outlined text-[17px]">document_scanner</span>
                                Chấm phiếu trả lời
                            </span>
                            <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                        </a>

                        <a href="{{ route('teacher.results.index') }}"
                            class="flex items-center justify-between rounded-[2px] border border-violet-200 bg-violet-50 p-3 text-violet-700 transition hover:bg-violet-100 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                            <span class="flex items-center gap-2 text-[11px] font-bold">
                                <span class="material-symbols-outlined text-[17px]">leaderboard</span>
                                Xem và xuất kết quả
                            </span>
                            <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                        </a>
                    </div>
                </section>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                update
                            </span>
                            Bài chấm mới nhất
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Các bài vừa được AI chấm hoặc giảng viên hiệu chỉnh gần đây.
                        </p>
                    </div>

                    <a href="{{ route('teacher.grading.index') }}"
                        class="inline-flex h-7 shrink-0 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-2 text-[10px] font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                        Tất cả
                        <span class="material-symbols-outlined text-[13px]">arrow_forward</span>
                    </a>
                </div>
            </div>

            <div class="app-card-body overflow-hidden">
                @if (($latestSubmissions ?? collect())->count() > 0)
                    <table class="w-full table-fixed text-left text-[10px]">
                        <colgroup>
                            <col class="w-[24%]">
                            <col class="w-[28%]">
                            <col class="w-[14%]">
                            <col class="w-[10%]">
                            <col class="w-[16%]">
                            <col class="w-[8%]">
                        </colgroup>

                        <thead
                            class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                            <tr>
                                <th class="px-2 py-2">Sinh viên</th>
                                <th class="px-2 py-2">Kỳ thi</th>
                                <th class="px-2 py-2">Mã/STT</th>
                                <th class="px-2 py-2">Điểm</th>
                                <th class="px-2 py-2">Trạng thái</th>
                                <th class="px-2 py-2 text-right">Xem</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($latestSubmissions as $submission)
                                @php
                                    $statusInfo = $statusMap[$submission->status] ?? [
                                        'label' => $submission->status,
                                        'class' =>
                                            'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                    ];
                                @endphp

                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                    <td class="px-2 py-2 align-top">
                                        <div class="truncate font-mono font-bold text-slate-900 dark:text-slate-100"
                                            title="{{ $submission->student_code }}">
                                            {{ $submission->student_code }}
                                        </div>

                                        <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400"
                                            title="{{ $submission->original_filename }}">
                                            {{ $submission->original_filename ?: 'Không có file' }}
                                        </div>
                                    </td>

                                    <td class="px-2 py-2 align-top">
                                        <div class="truncate font-bold text-slate-800 dark:text-slate-100"
                                            title="{{ $submission->exam->subject_code ?? '--' }}">
                                            {{ $submission->exam->subject_code ?? '--' }}
                                        </div>

                                        <div class="mt-0.5 truncate text-[9px] text-slate-500"
                                            title="{{ $submission->exam->subject_name ?? '--' }}">
                                            {{ $submission->exam->subject_name ?? '--' }}
                                        </div>
                                    </td>

                                    <td class="px-2 py-2 align-top">
                                        <div class="truncate font-mono font-bold text-slate-700 dark:text-slate-200"
                                            title="Mã đề {{ $submission->examCode->code ?? '--' }}">
                                            Mã {{ $submission->examCode->code ?? '--' }}
                                        </div>

                                        @if ($submission->sheet_number)
                                            <div
                                                class="mt-0.5 truncate text-[8px] font-bold text-blue-700 dark:text-blue-300">
                                                STT {{ $submission->sheet_number }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-2 py-2 align-top">
                                        <span
                                            class="inline-flex rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-extrabold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                            {{ number_format((float) $submission->score, 1) }}
                                        </span>
                                    </td>

                                    <td class="px-2 py-2 align-top">
                                        <span
                                            class="inline-flex max-w-full truncate rounded-[2px] border px-1.5 py-1 text-[9px] font-bold {{ $statusInfo['class'] }}"
                                            title="{{ $statusInfo['label'] }}">
                                            {{ $statusInfo['label'] }}
                                        </span>

                                        <div class="mt-0.5 truncate text-[8px] text-slate-500 dark:text-slate-400">
                                            {{ optional($submission->graded_at)->format('d/m H:i') ?: '--' }}
                                        </div>
                                    </td>

                                    <td class="px-2 py-2 text-right align-top">
                                        <a href="{{ route('teacher.grading.show', $submission) }}"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                            <span class="material-symbols-outlined text-[14px]">visibility</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div
                        class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                        Chưa có bài chấm nào gần đây.
                    </div>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">
                                    history
                                </span>
                                Đợt chấm gần đây
                            </h2>
                        </div>

                        <a href="{{ route('teacher.grading.index') }}"
                            class="text-[10px] font-bold text-blue-700 hover:underline dark:text-blue-300">
                            Tất cả
                        </a>
                    </div>
                </div>

                <div class="app-card-body">
                    @if (($latestBatches ?? collect())->count() > 0)
                        <div class="space-y-2">
                            @foreach ($latestBatches as $batch)
                                @php
                                    $batchInfo = $statusMap[$batch->status] ?? [
                                        'label' => $batch->status,
                                        'class' =>
                                            'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                    ];

                                    $totalFiles = max(1, (int) $batch->total_files);
                                    $processedPercent = min(
                                        100,
                                        round(((int) $batch->processed_files / $totalFiles) * 100),
                                    );
                                    $successPercent = min(
                                        100,
                                        round(((int) $batch->success_files / $totalFiles) * 100),
                                    );
                                    $warningPercent = min(
                                        100,
                                        round(((int) $batch->warning_files / $totalFiles) * 100),
                                    );
                                    $errorPercent = min(100, round(((int) $batch->error_files / $totalFiles) * 100));
                                @endphp

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 text-[11px] transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-950">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $batch->title }}">
                                                {{ $batch->title }}
                                            </div>

                                            <div class="mt-0.5 truncate text-[10px] text-slate-500 dark:text-slate-400">
                                                {{ $batch->exam->subject_code ?? 'Kỳ thi' }}
                                                @if ($batch->examCode)
                                                    · Mã đề {{ $batch->examCode->code }}
                                                @endif
                                            </div>
                                        </div>

                                        <span
                                            class="shrink-0 rounded-[2px] border px-2 py-1 text-[9px] font-bold {{ $batchInfo['class'] }}">
                                            {{ $batchInfo['label'] }}
                                        </span>
                                    </div>

                                    <div class="mt-3">
                                        <div
                                            class="mb-1 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                                            <span>Tiến độ xử lý</span>
                                            <span class="font-mono font-bold text-slate-700 dark:text-slate-200">
                                                {{ $batch->processed_files }}/{{ $batch->total_files }}
                                            </span>
                                        </div>

                                        <div class="h-2 overflow-hidden rounded-[2px] bg-slate-100 dark:bg-slate-800">
                                            <div class="h-full bg-blue-700 dark:bg-blue-400"
                                                style="width: {{ $processedPercent }}%;">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-2 text-center text-[10px]">
                                        <div
                                            class="rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 dark:border-emerald-900 dark:bg-emerald-950/40">
                                            <div class="font-extrabold text-emerald-700 dark:text-emerald-300">
                                                {{ $batch->success_files }}
                                            </div>
                                            <div class="text-[9px] text-emerald-700 dark:text-emerald-300">
                                                OK
                                            </div>
                                        </div>

                                        <div
                                            class="rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 dark:border-amber-900 dark:bg-amber-950/40">
                                            <div class="font-extrabold text-amber-700 dark:text-amber-300">
                                                {{ $batch->warning_files }}
                                            </div>
                                            <div class="text-[9px] text-amber-700 dark:text-amber-300">
                                                Cảnh báo
                                            </div>
                                        </div>

                                        <div
                                            class="rounded-[2px] border border-red-200 bg-red-50 px-2 py-1 dark:border-red-900 dark:bg-red-950/40">
                                            <div class="font-extrabold text-red-700 dark:text-red-300">
                                                {{ $batch->error_files }}
                                            </div>
                                            <div class="text-[9px] text-red-700 dark:text-red-300">
                                                Lỗi
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 grid grid-cols-2 gap-2">
                                        <a href="{{ route('teacher.grading.index', ['batch_id' => $batch->id]) }}"
                                            class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                            <span class="material-symbols-outlined text-[13px]">fact_check</span>
                                            Bài chấm
                                        </a>

                                        <a href="{{ route('teacher.results.index', ['batch_id' => $batch->id]) }}"
                                            class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-2 text-[10px] font-bold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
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
                <div class="app-card-header">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">
                                    folder_open
                                </span>
                                Kỳ thi gần đây
                            </h2>
                        </div>

                        <a href="{{ route('teacher.exams.index') }}"
                            class="text-[10px] font-bold text-blue-700 hover:underline dark:text-blue-300">
                            Tất cả
                        </a>
                    </div>
                </div>

                <div class="app-card-body">
                    @if (($latestExams ?? collect())->count() > 0)
                        <div class="space-y-2">
                            @foreach ($latestExams as $exam)
                                @php
                                    $examCodeCount = (int) ($exam->exam_codes_count ?? 0);
                                    $answerKeyCount = (int) ($exam->answer_keys_count ?? 0);
                                    $questionCount = (int) ($exam->question_count ?? 0);

                                    $isReady =
                                        $examCodeCount > 0 && $questionCount > 0 && $answerKeyCount >= $questionCount;

                                    $examStatusLabel = $isReady ? 'Đủ cấu hình' : 'Chưa đủ';
                                    $examStatusClass = $isReady
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                        : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300';

                                    $answerPercent =
                                        $questionCount > 0
                                            ? min(100, round(($answerKeyCount / $questionCount) * 100))
                                            : 0;
                                @endphp

                                <div
                                    class="rounded-[2px] border border-slate-200 bg-white p-3 text-[11px] transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-950">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="truncate font-bold text-slate-900 dark:text-slate-100"
                                                title="{{ $exam->subject_code }} - {{ $exam->subject_name }}">
                                                {{ $exam->subject_code }} - {{ $exam->subject_name }}
                                            </div>

                                            <div class="mt-0.5 truncate text-[10px] text-slate-500 dark:text-slate-400">
                                                {{ $exam->semester ?: 'Chưa có học kỳ' }} ·
                                                {{ $exam->school_year ?: 'Chưa có năm học' }}
                                                @if ($exam->class_group)
                                                    · Nhóm {{ $exam->class_group }}
                                                @endif
                                            </div>
                                        </div>

                                        <span
                                            class="shrink-0 rounded-[2px] border px-2 py-1 text-[9px] font-bold {{ $examStatusClass }}">
                                            {{ $examStatusLabel }}
                                        </span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-2 text-center text-[10px]">
                                        <div
                                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 dark:border-slate-800 dark:bg-slate-950">
                                            <div class="font-extrabold text-slate-900 dark:text-slate-100">
                                                {{ $examCodeCount }}
                                            </div>
                                            <div class="text-[9px] text-slate-500 dark:text-slate-400">
                                                Mã đề
                                            </div>
                                        </div>

                                        <div
                                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 dark:border-slate-800 dark:bg-slate-950">
                                            <div class="font-extrabold text-slate-900 dark:text-slate-100">
                                                {{ $answerKeyCount }}
                                            </div>
                                            <div class="text-[9px] text-slate-500 dark:text-slate-400">
                                                Đáp án
                                            </div>
                                        </div>

                                        <div
                                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 dark:border-slate-800 dark:bg-slate-950">
                                            <div class="font-extrabold text-slate-900 dark:text-slate-100">
                                                {{ $questionCount }}
                                            </div>
                                            <div class="text-[9px] text-slate-500 dark:text-slate-400">
                                                Câu
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <div
                                            class="mb-1 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400">
                                            <span>Tiến độ nhập đáp án</span>
                                            <span class="font-mono font-bold text-slate-700 dark:text-slate-200">
                                                {{ $answerPercent }}%
                                            </span>
                                        </div>

                                        <div class="h-2 overflow-hidden rounded-[2px] bg-slate-100 dark:bg-slate-800">
                                            <div class="h-full {{ $isReady ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-amber-600 dark:bg-amber-400' }}"
                                                style="width: {{ $answerPercent }}%;">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 grid grid-cols-2 gap-2">
                                        <a href="{{ route('teacher.exams.show', $exam) }}"
                                            class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                            <span class="material-symbols-outlined text-[13px]">visibility</span>
                                            Chi tiết
                                        </a>

                                        <a href="{{ route('teacher.grading.index', ['exam_id' => $exam->id]) }}"
                                            class="inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-2 text-[10px] font-bold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                                            <span class="material-symbols-outlined text-[13px]">document_scanner</span>
                                            Chấm bài
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                            Chưa có kỳ thi nào. Hãy tạo kỳ thi đầu tiên để bắt đầu.
                        </div>
                    @endif
                </div>
            </section>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dailyStats = @json($dailyStats ?? []);
            const statusSummary = @json($statusSummary ?? []);
            const scoreBuckets = @json($scoreBuckets ?? []);

            if (typeof Chart === 'undefined') {
                console.warn('Chart.js chưa được tải. Kiểm tra resources/js/app.js hoặc Vite build.');
                return;
            }

            const isDark = document.documentElement.classList.contains('dark');

            const textColor = isDark ? '#cbd5e1' : '#475569';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)';

            const centerTextPlugin = {
                id: 'centerText',
                afterDraw(chart, args, options) {
                    if (!options || !options.text) {
                        return;
                    }

                    const {
                        ctx,
                        chartArea
                    } = chart;

                    if (!chartArea) {
                        return;
                    }

                    const centerX = (chartArea.left + chartArea.right) / 2;
                    const centerY = (chartArea.top + chartArea.bottom) / 2;

                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    ctx.fillStyle = isDark ? '#f8fafc' : '#0f172a';
                    ctx.font = '800 22px Inter, system-ui, sans-serif';
                    ctx.fillText(options.text, centerX, centerY - 8);

                    ctx.fillStyle = isDark ? '#94a3b8' : '#64748b';
                    ctx.font = '700 10px Inter, system-ui, sans-serif';
                    ctx.fillText(options.subtext || 'bài chấm', centerX, centerY + 14);

                    ctx.restore();
                }
            };

            const dailyCanvas = document.getElementById('dailySubmissionsChart');

            if (dailyCanvas) {
                const dailyPointRadius = dailyStats.length > 14 ? 2 : 4;
                const dailyPointHoverRadius = dailyStats.length > 14 ? 4 : 6;

                new Chart(dailyCanvas, {
                    type: 'line',
                    data: {
                        labels: dailyStats.map(item => item.date),
                        datasets: [{
                                label: 'Tổng bài chấm',
                                data: dailyStats.map(item => Number(item.total || 0)),
                                borderColor: '#2563eb',
                                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: dailyPointRadius,
                                pointHoverRadius: dailyPointHoverRadius,
                                borderWidth: 2,
                            },
                            {
                                label: 'Cần kiểm tra',
                                data: dailyStats.map(item => Number(item.warning || 0)),
                                borderColor: '#d97706',
                                backgroundColor: 'rgba(217, 119, 6, 0.08)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: dailyPointRadius,
                                pointHoverRadius: dailyPointHoverRadius,
                                borderWidth: 2,
                            },
                            {
                                label: 'Đã hiệu chỉnh',
                                data: dailyStats.map(item => Number(item.reviewed || 0)),
                                borderColor: '#7c3aed',
                                backgroundColor: 'rgba(124, 58, 237, 0.08)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: dailyPointRadius,
                                pointHoverRadius: dailyPointHoverRadius,
                                borderWidth: 2,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: textColor,
                                    boxWidth: 10,
                                    boxHeight: 10,
                                    usePointStyle: true,
                                    font: {
                                        size: 10,
                                        weight: 'bold',
                                    },
                                },
                            },
                            tooltip: {
                                backgroundColor: isDark ? '#020617' : '#ffffff',
                                titleColor: isDark ? '#f8fafc' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? '#334155' : '#e2e8f0',
                                borderWidth: 1,
                                padding: 10,
                                displayColors: true,
                                callbacks: {
                                    title: function(items) {
                                        const index = items?.[0]?.dataIndex ?? 0;

                                        return dailyStats[index]?.label || dailyStats[index]?.date ||
                                        '';
                                    },
                                    label: function(context) {
                                        return `${context.dataset.label}: ${context.raw} bài`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                ticks: {
                                    color: textColor,
                                    autoSkip: true,
                                    maxTicksLimit: dailyStats.length > 14 ? 8 : 7,
                                    maxRotation: 0,
                                    minRotation: 0,
                                    font: {
                                        size: dailyStats.length > 14 ? 9 : 10,
                                        weight: 'bold',
                                    },
                                },
                                grid: {
                                    display: false,
                                },
                            },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: textColor,
                                    precision: 0,
                                    font: {
                                        size: 10,
                                    },
                                },
                                grid: {
                                    color: gridColor,
                                },
                            },
                        },
                    },
                });
            }

            const statusCanvas = document.getElementById('submissionStatusChart');

            if (statusCanvas) {
                const statusData = [
                    Number(statusSummary.graded || 0),
                    Number(statusSummary.warning || 0),
                    Number(statusSummary.manual_review || 0),
                    Number(statusSummary.reviewed || 0),
                ];

                const statusTotal = statusData.reduce((sum, value) => sum + value, 0);

                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Đã chấm', 'Cảnh báo', 'Cần kiểm tra', 'Đã hiệu chỉnh'],
                        datasets: [{
                            data: statusTotal > 0 ? statusData : [1],
                            backgroundColor: statusTotal > 0 ?
                                ['#059669', '#d97706', '#dc2626', '#7c3aed'] :
                                ['#cbd5e1'],
                            borderColor: isDark ? '#020617' : '#ffffff',
                            borderWidth: 3,
                            hoverOffset: 6,
                        }, ],
                    },
                    plugins: [centerTextPlugin],
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            centerText: {
                                text: String(statusTotal),
                                subtext: 'bài chấm',
                            },
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: textColor,
                                    boxWidth: 10,
                                    boxHeight: 10,
                                    usePointStyle: true,
                                    font: {
                                        size: 10,
                                        weight: 'bold',
                                    },
                                    filter: function() {
                                        return statusTotal > 0;
                                    },
                                },
                            },
                            tooltip: {
                                enabled: statusTotal > 0,
                                backgroundColor: isDark ? '#020617' : '#ffffff',
                                titleColor: isDark ? '#f8fafc' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? '#334155' : '#e2e8f0',
                                borderWidth: 1,
                                padding: 10,
                                callbacks: {
                                    label: function(context) {
                                        const value = Number(context.raw || 0);
                                        const percent = statusTotal > 0 ?
                                            ((value / statusTotal) * 100).toFixed(1) :
                                            0;

                                        return `${context.label}: ${value} bài (${percent}%)`;
                                    },
                                },
                            },
                        },
                    },
                });
            }

            const scoreCanvas = document.getElementById('scoreDistributionChart');

            if (scoreCanvas) {
                const scoreData = scoreBuckets.map(item => Number(item.count || 0));
                const scoreTotal = scoreData.reduce((sum, value) => sum + value, 0);

                const scoreColors = [
                    '#dc2626',
                    '#d97706',
                    '#2563eb',
                    '#7c3aed',
                    '#059669',
                ];

                new Chart(scoreCanvas, {
                    type: 'bar',
                    data: {
                        labels: scoreTotal > 0 ?
                            scoreBuckets.map(item => item.label) :
                            ['Chưa có dữ liệu'],
                        datasets: [{
                            label: 'Số bài',
                            data: scoreTotal > 0 ? scoreData : [0],
                            backgroundColor: scoreTotal > 0 ?
                                scoreBuckets.map((item, index) => scoreColors[index] || '#2563eb') :
                                ['#cbd5e1'],
                            borderRadius: 3,
                            barThickness: 30,
                            maxBarThickness: 36,
                        }, ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false,
                            },
                            tooltip: {
                                enabled: scoreTotal > 0,
                                backgroundColor: isDark ? '#020617' : '#ffffff',
                                titleColor: isDark ? '#f8fafc' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? '#334155' : '#e2e8f0',
                                borderWidth: 1,
                                padding: 10,
                                callbacks: {
                                    label: function(context) {
                                        const value = Number(context.raw || 0);
                                        const percent = scoreTotal > 0 ?
                                            ((value / scoreTotal) * 100).toFixed(1) :
                                            0;

                                        return `${value} bài (${percent}%)`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                ticks: {
                                    color: textColor,
                                    font: {
                                        size: 10,
                                        weight: 'bold',
                                    },
                                },
                                grid: {
                                    display: false,
                                },
                            },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: textColor,
                                    precision: 0,
                                    font: {
                                        size: 10,
                                    },
                                },
                                grid: {
                                    color: gridColor,
                                },
                            },
                        },
                    },
                });
            }
        });
    </script>
@endsection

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

        // Đã cập nhật class theo phong cách bo tròn và màu sắc nhẹ nhàng, hiện đại hơn
        $statusMap = [
            'graded' => [
                'label' => 'Đã chấm',
                'class' =>
                    'bg-emerald-100/50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
                'icon' => 'check_circle',
            ],
            'warning' => [
                'label' => 'Cảnh báo',
                'class' =>
                    'bg-amber-100/50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
                'icon' => 'warning',
            ],
            'manual_review' => [
                'label' => 'Cần kiểm tra',
                'class' =>
                    'bg-red-100/50 text-red-700 border-red-200 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/20',
                'icon' => 'rule',
            ],
            'reviewed' => [
                'label' => 'Đã hiệu chỉnh',
                'class' =>
                    'bg-sky-100/50 text-sky-700 border-sky-200 dark:bg-sky-500/10 dark:text-sky-400 dark:border-sky-500/20',
                'icon' => 'done_all',
            ],
            'completed' => [
                'label' => 'Hoàn tất',
                'class' =>
                    'bg-emerald-100/50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
                'icon' => 'task_alt',
            ],
            'completed_with_warning' => [
                'label' => 'Có cảnh báo',
                'class' =>
                    'bg-amber-100/50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
                'icon' => 'warning_amber',
            ],
            'failed' => [
                'label' => 'Thất bại',
                'class' =>
                    'bg-red-100/50 text-red-700 border-red-200 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/20',
                'icon' => 'error',
            ],
            'processing' => [
                'label' => 'Đang xử lý',
                'class' =>
                    'bg-sky-100/50 text-sky-700 border-sky-200 dark:bg-sky-500/10 dark:text-sky-400 dark:border-sky-500/20',
                'icon' => 'sync',
            ],
        ];

        $examStatusMap = [
            'draft' => [
                'label' => 'Nháp',
                'class' =>
                    'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ],
            'ready' => [
                'label' => 'Sẵn sàng',
                'class' =>
                    'bg-sky-100/50 text-sky-700 border-sky-200 dark:bg-sky-500/10 dark:text-sky-400 dark:border-sky-500/20',
            ],
            'grading' => [
                'label' => 'Đang chấm',
                'class' =>
                    'bg-amber-100/50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
            ],
            'reviewing' => [
                'label' => 'Cần kiểm tra',
                'class' =>
                    'bg-red-100/50 text-red-700 border-red-200 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/20',
            ],
            'completed' => [
                'label' => 'Hoàn tất',
                'class' =>
                    'bg-emerald-100/50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
            ],
            'archived' => [
                'label' => 'Lưu trữ',
                'class' =>
                    'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ],
        ];

        $statusBadge = function (?string $status) use ($statusMap) {
            $item = $statusMap[$status ?: 'graded'] ?? [
                'label' => $status ?: '--',
                'class' =>
                    'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                'icon' => 'info',
            ];

            $iconMap = [
                'check_circle' => 'circle-check',
                'warning' => 'triangle-alert',
                'rule' => 'list-checks',
                'done_all' => 'check-check',
                'task_alt' => 'circle-check-big',
                'warning_amber' => 'triangle-alert',
                'error' => 'circle-alert',
                'sync' => 'refresh-cw',
                'info' => 'info',
            ];
            $lucideIcon = $iconMap[$item['icon']] ?? 'circle';

            return '<span class="inline-flex items-center gap-1 max-w-full truncate rounded-lg border px-2 py-0.5 text-[10px] font-medium ' .
                $item['class'] .
                '"><i data-lucide="' .
                $lucideIcon .
                '" class="inline-block h-[1em] w-[1em] align-[-0.125em] text-[12px]"></i>' .
                e($item['label']) .
                '</span>';
        };

        $examBadge = function (?string $status) use ($examStatusMap) {
            $item = $examStatusMap[$status ?: 'draft'] ?? [
                'label' => $status ?: '--',
                'class' =>
                    'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ];

            return '<span class="inline-flex items-center max-w-full truncate rounded-lg border px-2 py-0.5 text-[10px] font-medium ' .
                $item['class'] .
                '">' .
                e($item['label']) .
                '</span>';
        };

        $publishedPercent = ($totalGroups ?? 0) > 0 ? round((($publishedGroups ?? 0) / max(1, $totalGroups)) * 100) : 0;
        $canCreateExam = auth()->user()?->hasPermission('exam.create') ?? false;
        $canUploadSubmission = auth()->user()?->hasPermission('submission.upload') ?? false;
        $canViewExam = auth()->user()?->hasPermission('exam.view') ?? false;
        $canViewResult = auth()->user()?->hasPermission('result.view') ?? false;
    @endphp

    <div class="space-y-6 max-w-[1400px] mx-auto">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between ui-reveal">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">
                    Tổng quan chấm bài OMR
                </h1>
                <p class="mt-1 text-[13px] text-slate-500 dark:text-slate-400">
                    Theo dõi kỳ thi, bài chấm, cảnh báo và tình trạng công bố điểm cho sinh viên.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div
                    class="flex h-9 items-center rounded-lg border border-slate-200 bg-white p-1 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <a href="{{ route('teacher.dashboard', ['range' => '7d']) }}"
                        class="inline-flex h-full items-center justify-center rounded-md px-3 text-[11px] font-semibold transition-colors {{ ($range ?? '7d') === '7d' ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        7 ngày
                    </a>
                    <a href="{{ route('teacher.dashboard', ['range' => '30d']) }}"
                        class="inline-flex h-full items-center justify-center rounded-md px-3 text-[11px] font-semibold transition-colors {{ ($range ?? '7d') === '30d' ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        30 ngày
                    </a>
                    <a href="{{ route('teacher.dashboard', ['range' => 'all']) }}"
                        class="inline-flex h-full items-center justify-center rounded-md px-3 text-[11px] font-semibold transition-colors {{ ($range ?? '7d') === 'all' ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        Tất cả
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canCreateExam)
                        <a href="{{ route('teacher.exams.create') }}"
                            class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-sky-600 px-4 text-[12px] font-medium text-white shadow-sm transition hover:bg-sky-700 focus:ring-2 focus:ring-sky-500/30">
                            <x-icon name="add" class="text-[16px]" />
                            Tạo kỳ thi
                        </a>
                    @endif
                    @if ($canUploadSubmission)
                        <a href="{{ route('teacher.grading.index') }}"
                            class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 text-[12px] font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-sky-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                            <x-icon name="document_scanner" class="text-[16px]" />
                            Chấm bài
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 ui-reveal">
            <a href="{{ route('teacher.exams.index') }}"
                class="group relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:border-sky-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-700">
                <div
                    class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-sky-50 opacity-50 transition-transform duration-500 group-hover:scale-150 dark:bg-sky-900/20">
                </div>
                <div class="relative z-10 flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Tổng kỳ thi</p>
                        <h3 class="mt-1 text-3xl font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalExams ?? 0) }}</h3>
                    </div>
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-400">
                        <x-icon name="assignment" class="text-[20px]" />
                    </div>
                </div>
            </a>

            @if ($canUploadSubmission)
                <a href="{{ route('teacher.grading.index') }}"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-700">
                    <div
                        class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-emerald-50 opacity-50 transition-transform duration-500 group-hover:scale-150 dark:bg-emerald-900/20">
                    </div>
                    <div class="relative z-10 flex items-start justify-between">
                        <div>
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Bài đã chấm</p>
                            <h3 class="mt-1 text-3xl font-bold text-slate-900 dark:text-slate-100">
                                {{ number_format($totalSubmissions ?? 0) }}</h3>
                        </div>
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-400">
                            <x-icon name="fact_check" class="text-[20px]" />
                        </div>
                    </div>
                    <div
                        class="relative z-10 mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span>Hôm nay</span>
                        <span
                            class="font-semibold text-emerald-600 dark:text-emerald-400">+{{ number_format($activitySummary['today_submissions'] ?? 0) }}
                            bài</span>
                    </div>
                </a>
            @endif

            @if ($canUploadSubmission)
                <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:border-amber-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-amber-700">
                    <div
                        class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-amber-50 opacity-50 transition-transform duration-500 group-hover:scale-150 dark:bg-amber-900/20">
                    </div>
                    <div class="relative z-10 flex items-start justify-between">
                        <div>
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Cần kiểm tra</p>
                            <h3 class="mt-1 text-3xl font-bold text-amber-600 dark:text-amber-500">
                                {{ number_format($needReviewCount ?? 0) }}</h3>
                        </div>
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-400">
                            <x-icon name="rule" class="text-[20px]" />
                        </div>
                    </div>
                    <div
                        class="relative z-10 mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span>Tỉ lệ cảnh báo</span>
                        <span
                            class="font-semibold text-amber-600 dark:text-amber-400">{{ $scoreSummary['warning_rate'] ?? 0 }}%</span>
                    </div>
                </a>
            @endif

            @if ($canViewResult)
                <a href="{{ route('teacher.results.index') }}"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:border-sky-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-700">
                    <div
                        class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-sky-50 opacity-50 transition-transform duration-500 group-hover:scale-150 dark:bg-sky-900/20">
                    </div>
                    <div class="relative z-10 flex items-start justify-between">
                        <div>
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Đã công bố</p>
                            <h3
                                class="mt-1 flex items-baseline gap-1 text-3xl font-bold text-slate-900 dark:text-slate-100">
                                {{ number_format($publishedGroups ?? 0) }}
                                <span class="text-sm font-medium text-slate-400">/
                                    {{ number_format($totalGroups ?? 0) }}</span>
                            </h3>
                        </div>
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-400">
                            <x-icon name="campaign" class="text-[20px]" />
                        </div>
                    </div>
                    <div class="relative z-10 mt-4">
                        <div class="mb-1.5 flex items-center justify-between text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400">Tiến độ công bố</span>
                            <span
                                class="font-semibold text-sky-600 dark:text-sky-400">{{ $publishedPercent }}%</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full bg-sky-500 transition-all duration-500"
                                style="width: {{ min(100, $publishedPercent) }}%;"></div>
                        </div>
                    </div>
                </a>
            @endif
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <section
                    class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 ui-reveal">
                    <div
                        class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <h2 class="text-[15px] font-semibold text-slate-900 dark:text-slate-100">Hoạt động chấm bài</h2>
                    </div>
                    <div class="p-5">
                        <div class="h-[320px] w-full">
                            <canvas id="dailySubmissionsChart"></canvas>
                        </div>
                    </div>
                </section>

                <section
                    class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 ui-reveal">
                    <div
                        class="flex items-center justify-between border-b border-slate-100 bg-slate-50/50 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/50">
                        <div>
                            <h2 class="text-[15px] font-semibold text-slate-900 dark:text-slate-100">Bài cần kiểm tra</h2>
                            <p class="mt-0.5 text-[12px] text-slate-500 dark:text-slate-400">Ưu tiên xử lý bài có cảnh báo.
                            </p>
                        </div>
                        @if ($canUploadSubmission)
                            <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                                class="text-[12px] font-medium text-sky-600 hover:text-sky-700 hover:underline dark:text-sky-400">
                                Xem tất cả
                            </a>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        @if (($needReviewSubmissions ?? collect())->count() > 0)
                            <table class="w-full text-left md:min-w-[560px]">
                                <thead
                                    class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                    <tr>
                                        <th class="px-5 py-3">Bài làm</th>
                                        <th class="col-secondary px-5 py-3">Kỳ thi</th>
                                        <th class="col-secondary px-5 py-3">Điểm</th>
                                        <th class="px-5 py-3">Trạng thái</th>
                                        <th class="px-5 py-3 text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-[13px] dark:divide-slate-800">
                                    @foreach ($needReviewSubmissions as $submission)
                                        <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                            <td class="px-5 py-3">
                                                <div class="font-mono font-medium text-slate-900 dark:text-slate-100">
                                                    {{ $submission->student_code ?: '--' }}</div>
                                                <div class="mt-0.5 truncate text-[11px] text-slate-500 max-w-[150px]">
                                                    {{ $submission->original_filename ?: '--' }}</div>
                                            </td>
                                            <td class="col-secondary px-5 py-3">
                                                <div class="font-medium text-slate-800 dark:text-slate-200">
                                                    {{ $submission->exam->subject_code ?? '--' }}</div>
                                                <div class="mt-0.5 text-[11px] text-slate-500">Mã đề: <span
                                                        class="font-mono">{{ $submission->examCode->code ?? '--' }}</span>
                                                </div>
                                            </td>
                                            <td class="col-secondary px-5 py-3 font-medium text-slate-900 dark:text-slate-100">
                                                {{ $submission->score !== null ? number_format((float) $submission->score, 1) : '--' }}
                                            </td>
                                            <td class="px-5 py-3">
                                                {!! $statusBadge($submission->status) !!}
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <a href="{{ route('teacher.grading.show', $submission) }}"
                                                    class="inline-flex items-center justify-center rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-sky-600 transition-colors dark:hover:bg-slate-800 dark:hover:text-sky-400"
                                                    title="Chi tiết">
                                                    <x-icon name="visibility" class="text-[18px]" />
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="flex flex-col items-center justify-center px-5 py-10 text-center">
                                <div
                                    class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-500 dark:bg-emerald-500/10">
                                    <x-icon name="task_alt" class="text-[24px]" />
                                </div>
                                <p class="text-[13px] font-medium text-slate-600 dark:text-slate-300">Tuyệt vời! Không có
                                    bài nào cần kiểm tra.</p>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="space-y-6 lg:col-span-1">
                @if (($needReviewCount ?? 0) > 0 || ($unpublishedGroups ?? 0) > 0)
                    <div class="space-y-3 ui-reveal">
                        @if (($needReviewCount ?? 0) > 0 && $canUploadSubmission)
                            <div
                                class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/20 dark:bg-amber-500/10">
                                <x-icon name="warning" class="shrink-0 text-amber-500" />
                                <div>
                                    <h4 class="text-[13px] font-semibold text-amber-800 dark:text-amber-300">Cần xử lý
                                        {{ number_format($needReviewCount) }} bài</h4>
                                    <p class="mt-1 text-[12px] text-amber-700/80 dark:text-amber-400/80">Bạn có bài thi bị
                                        cảnh báo cần kiểm tra trước khi công bố điểm.</p>
                                    <a href="{{ route('teacher.grading.index', ['status' => 'needs_review']) }}"
                                        class="mt-2 inline-block text-[12px] font-semibold text-amber-700 hover:underline dark:text-amber-400">Kiểm
                                        tra ngay &rarr;</a>
                                </div>
                            </div>
                        @endif

                        @if (($unpublishedGroups ?? 0) > 0 && $canViewResult)
                            <div
                                class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 dark:border-sky-500/20 dark:bg-sky-500/10">
                                <x-icon name="campaign" class="shrink-0 text-sky-500" />
                                <div>
                                    <h4 class="text-[13px] font-semibold text-sky-800 dark:text-sky-300">
                                        {{ number_format($unpublishedGroups) }} nhóm chưa công bố</h4>
                                    <p class="mt-1 text-[12px] text-sky-700/80 dark:text-sky-400/80">Có nhóm thi đã chấm
                                        xong nhưng chưa mở điểm cho sinh viên.</p>
                                    <a href="{{ route('teacher.exams.index') }}"
                                        class="mt-2 inline-block text-[12px] font-semibold text-sky-700 hover:underline dark:text-sky-400">Đến
                                        trang kỳ thi &rarr;</a>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <section
                    class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 ui-reveal">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <h2 class="text-[15px] font-semibold text-slate-900 dark:text-slate-100">Tổng quan kết quả</h2>
                    </div>

                    <div class="p-5 space-y-6">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="rounded-lg bg-slate-50 p-3 text-center dark:bg-slate-800/50">
                                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Trung bình</div>
                                <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">
                                    {{ number_format((float) ($scoreSummary['average'] ?? 0), 2) }}</div>
                            </div>
                            <div class="rounded-lg bg-emerald-50 p-3 text-center dark:bg-emerald-500/10">
                                <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Cao nhất</div>
                                <div class="mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-300">
                                    {{ number_format((float) ($scoreSummary['max'] ?? 0), 2) }}</div>
                            </div>
                            <div class="rounded-lg bg-red-50 p-3 text-center dark:bg-red-500/10">
                                <div class="text-[11px] font-medium text-red-600 dark:text-red-400">Thấp nhất</div>
                                <div class="mt-1 text-xl font-bold text-red-700 dark:text-red-300">
                                    {{ number_format((float) ($scoreSummary['min'] ?? 0), 2) }}</div>
                            </div>
                        </div>

                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-[13px] font-medium text-slate-900 dark:text-slate-100">Cơ cấu trạng thái
                                </h3>
                                <span class="text-[11px] text-slate-500">{{ number_format($totalSubmissions ?? 0) }}
                                    bài</span>
                            </div>
                            <div class="h-[180px]">
                                <canvas id="submissionStatusChart"></canvas>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-[13px] font-medium text-slate-900 dark:text-slate-100">Phân bố điểm</h3>
                                <span class="text-[11px] text-slate-500">Thang 10</span>
                            </div>
                            <div class="h-[180px]">
                                <canvas id="scoreDistributionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section
                class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 ui-reveal">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h2 class="text-[15px] font-semibold text-slate-900 dark:text-slate-100">Đợt chấm gần đây</h2>
                    @if ($canUploadSubmission)
                        <a href="{{ route('teacher.grading.index') }}"
                            class="text-[12px] font-medium text-sky-600 hover:text-sky-700 hover:underline dark:text-sky-400">Xem
                            tất cả</a>
                    @endif
                </div>

                <div class="p-5">
                    @if (($latestBatches ?? collect())->count() > 0)
                        <div class="space-y-3">
                            @foreach ($latestBatches as $batch)
                                @php
                                    $batchInfo = $statusMap[$batch->status] ?? [
                                        'label' => $batch->status ?: '--',
                                        'class' => 'bg-slate-100 text-slate-600',
                                    ];
                                    $totalFiles = max(1, (int) $batch->total_files);
                                    $processedPercent = min(
                                        100,
                                        round(((int) $batch->processed_files / $totalFiles) * 100),
                                    );
                                @endphp

                                <div
                                    class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 transition-colors hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900/50 dark:hover:bg-slate-800">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <h4
                                                class="truncate text-[13px] font-semibold text-slate-900 dark:text-slate-100">
                                                {{ $batch->title }}</h4>
                                            <p class="mt-0.5 truncate text-[11px] text-slate-500">
                                                {{ $batch->exam->subject_code ?? 'Kỳ thi' }}
                                                @if ($batch->examCode)
                                                    · Mã đề {{ $batch->examCode->code }}
                                                @endif
                                            </p>
                                        </div>
                                        <span
                                            class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium {{ $batchInfo['class'] }}">
                                            {{ $batchInfo['label'] }}
                                        </span>
                                    </div>

                                    <div class="mt-3">
                                        <div class="mb-1.5 flex justify-between text-[11px]">
                                            <span class="text-slate-500">Tiến độ ({{ $processedPercent }}%)</span>
                                            <span
                                                class="font-medium text-slate-700 dark:text-slate-300">{{ $batch->processed_files }}/{{ $batch->total_files }}</span>
                                        </div>
                                        <div
                                            class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                            <div class="h-full rounded-full bg-sky-600 transition-all"
                                                style="width: {{ $processedPercent }}%;"></div>
                                        </div>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-2">
                                        <div class="rounded-md bg-emerald-50 py-1.5 text-center dark:bg-emerald-500/10">
                                            <div class="text-[14px] font-bold text-emerald-700 dark:text-emerald-400">
                                                {{ $batch->success_files }}</div>
                                            <div class="text-[10px] text-emerald-600 dark:text-emerald-500">OK</div>
                                        </div>
                                        <div class="rounded-md bg-amber-50 py-1.5 text-center dark:bg-amber-500/10">
                                            <div class="text-[14px] font-bold text-amber-700 dark:text-amber-400">
                                                {{ $batch->warning_files }}</div>
                                            <div class="text-[10px] text-amber-600 dark:text-amber-500">Cảnh báo</div>
                                        </div>
                                        <div class="rounded-md bg-red-50 py-1.5 text-center dark:bg-red-500/10">
                                            <div class="text-[14px] font-bold text-red-700 dark:text-red-400">
                                                {{ $batch->error_files }}</div>
                                            <div class="text-[10px] text-red-600 dark:text-red-500">Lỗi</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-8 text-center text-slate-500">
                            <x-icon name="folder_off" class="mb-2 text-[32px] opacity-20" />
                            <p class="text-[13px]">Chưa có đợt chấm nào.</p>
                        </div>
                    @endif
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 ui-reveal">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h2 class="text-[15px] font-semibold text-slate-900 dark:text-slate-100">Kỳ thi gần đây</h2>
                    <a href="{{ route('teacher.exams.index') }}"
                        class="text-[12px] font-medium text-sky-600 hover:text-sky-700 hover:underline dark:text-sky-400">Xem
                        tất cả</a>
                </div>

                <div class="p-5">
                    @if (($latestExams ?? collect())->count() > 0)
                        <div class="space-y-3">
                            @foreach ($latestExams as $exam)
                                @php
                                    $examCodeCount = (int) ($exam->exam_codes_count ?? 0);
                                    $answerKeyCount = (int) ($exam->answer_keys_count ?? 0);
                                    $questionCount = (int) ($exam->question_count ?? 0);
                                    $answerPercent =
                                        $questionCount > 0
                                            ? min(100, round(($answerKeyCount / $questionCount) * 100))
                                            : 0;
                                @endphp

                                <div
                                    class="rounded-lg border border-slate-200 bg-slate-50/50 p-4 transition-colors hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900/50 dark:hover:bg-slate-800">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <h4
                                                class="truncate text-[13px] font-semibold text-slate-900 dark:text-slate-100">
                                                {{ $exam->subject_code }} - {{ $exam->subject_name }}</h4>
                                            <p class="mt-0.5 truncate text-[11px] text-slate-500">
                                                {{ $exam->semester ?: 'Chưa có học kỳ' }} ·
                                                {{ $exam->school_year ?: 'Chưa có năm học' }} ·
                                                {{ $exam->exam_groups_count ?? 0 }} nhóm
                                            </p>
                                        </div>
                                        {!! $examBadge($exam->status) !!}
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-2">
                                        <div
                                            class="rounded-md bg-white py-1.5 text-center shadow-sm ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-slate-700">
                                            <div class="text-[13px] font-bold text-slate-800 dark:text-slate-200">
                                                {{ $examCodeCount }}</div>
                                            <div class="text-[10px] text-slate-500">Mã đề</div>
                                        </div>
                                        <div
                                            class="rounded-md bg-white py-1.5 text-center shadow-sm ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-slate-700">
                                            <div class="text-[13px] font-bold text-slate-800 dark:text-slate-200">
                                                {{ $answerKeyCount }}</div>
                                            <div class="text-[10px] text-slate-500">Đáp án</div>
                                        </div>
                                        <div
                                            class="rounded-md bg-white py-1.5 text-center shadow-sm ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-slate-700">
                                            <div class="text-[13px] font-bold text-slate-800 dark:text-slate-200">
                                                {{ $exam->submissions_count ?? 0 }}</div>
                                            <div class="text-[10px] text-slate-500">Bài thi</div>
                                        </div>
                                    </div>

                                    <div class="mt-4 flex gap-2">
                                        @if ($canViewExam)
                                            <a href="{{ route('teacher.exams.show', $exam) }}"
                                                class="flex flex-1 items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white py-1.5 text-[11px] font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                                                <x-icon name="visibility" class="text-[14px]" />
                                                Chi tiết
                                            </a>
                                        @endif
                                        @if ($canUploadSubmission)
                                            <a href="{{ route('teacher.grading.index', ['exam_id' => $exam->id]) }}"
                                                class="flex flex-1 items-center justify-center gap-1.5 rounded-md border border-sky-200 bg-sky-50 py-1.5 text-[11px] font-medium text-sky-700 transition-colors hover:bg-sky-100 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-400 dark:hover:bg-sky-500/20">
                                                <x-icon name="document_scanner" class="text-[14px]" />
                                                Chấm bài
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-8 text-center text-slate-500">
                            <x-icon name="assignment_add" class="mb-2 text-[32px] opacity-20" />
                            <p class="text-[13px]">Chưa có kỳ thi nào.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dailyStats = @json($dailyStats ?? []);
            const statusSummary = @json($statusSummary ?? []);
            const scoreBuckets = @json($scoreBuckets ?? []);

            if (typeof Chart === 'undefined') {
                console.warn('Chart.js chưa được tải.');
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
                                borderColor: '#0284c7',
                                backgroundColor: 'rgba(2, 132, 199, 0.12)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: dailyPointRadius,
                                pointHoverRadius: dailyPointHoverRadius,
                                borderWidth: 2,
                            },
                            {
                                label: 'Cần kiểm tra',
                                data: dailyStats.map(item => Number(item.warning || 0)),
                                borderColor: '#d97706', // Amber-600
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
                                borderColor: '#7c3aed', // Violet-600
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
                                        size: 11,
                                        weight: '500',
                                    },
                                },
                            },
                            tooltip: {
                                backgroundColor: isDark ? '#0f172a' : '#ffffff',
                                titleColor: isDark ? '#f8fafc' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? '#334155' : '#e2e8f0',
                                borderWidth: 1,
                                padding: 10,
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
                                        size: dailyStats.length > 14 ? 10 : 11,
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
                                        size: 11,
                                    },
                                },
                                grid: {
                                    color: gridColor,
                                    drawBorder: false,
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
                            backgroundColor: statusTotal > 0 ? ['#059669', '#d97706', '#dc2626',
                                '#7c3aed'
                            ] : ['#e2e8f0'],
                            borderColor: isDark ? '#0f172a' : '#ffffff',
                            borderWidth: 3,
                            hoverOffset: 6,
                        }],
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
                                    boxWidth: 8,
                                    boxHeight: 8,
                                    usePointStyle: true,
                                    font: {
                                        size: 11,
                                        weight: '500',
                                    },
                                    filter: function() {
                                        return statusTotal > 0;
                                    },
                                },
                            },
                            tooltip: {
                                enabled: statusTotal > 0,
                                backgroundColor: isDark ? '#0f172a' : '#ffffff',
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

                const scoreColors = ['#dc2626', '#f59e0b', '#3b82f6', '#8b5cf6', '#10b981'];

                new Chart(scoreCanvas, {
                    type: 'bar',
                    data: {
                        labels: scoreTotal > 0 ?
                            scoreBuckets.map(item => item.label) : ['Chưa có dữ liệu'],
                        datasets: [{
                            label: 'Số bài',
                            data: scoreTotal > 0 ? scoreData : [0],
                            backgroundColor: scoreTotal > 0 ?
                                scoreBuckets.map((item, index) => scoreColors[index] || '#3b82f6') :
                                ['#e2e8f0'],
                            borderRadius: 4,
                            barThickness: 24,
                            maxBarThickness: 32,
                        }],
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
                                backgroundColor: isDark ? '#0f172a' : '#ffffff',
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
                                        size: 11,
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
                                        size: 11,
                                    },
                                },
                                grid: {
                                    color: gridColor,
                                    drawBorder: false,
                                },
                            },
                        },
                    },
                });
            }
        });
    </script>
@endsection

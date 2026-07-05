@extends('layouts.app')

@section('page_title', 'Dashboard sinh viên')

@section('content')
    @php
        $canViewStudentScore = auth()->user()?->hasPermission('student.score.view') ?? false;
    @endphp
    @php
        $publishedSubmissions = $publishedSubmissions ?? collect();

        $summary = $summary ?? [
            'published_count' => $publishedCount ?? 0,
            'average_score' => $averageScore ?? null,
            'max_score' => $bestSubmission?->score ?? null,
            'min_score' => $lowestSubmission?->score ?? null,
            'warning_count' => $warningCount ?? 0,
            'multiple_count' => $multipleCount ?? 0,
            'best_submission' => $bestSubmission ?? null,
            'lowest_submission' => $lowestSubmission ?? null,
            'latest_submission' => $latestSubmission ?? null,
        ];

        $publishedCount = $summary['published_count'] ?? 0;
        $averageScore = $summary['average_score'] ?? null;
        $bestSubmission = $summary['best_submission'] ?? null;
        $lowestSubmission = $summary['lowest_submission'] ?? null;
        $latestSubmission = $summary['latest_submission'] ?? null;
        $warningCount = $summary['warning_count'] ?? 0;
        $multipleCount = $summary['multiple_count'] ?? 0;

        $scoreText = function ($score) {
            return $score !== null ? number_format((float) $score, 2) : '--';
        };

        $shortDate = function ($date) {
            return $date ? optional($date)->format('d/m/Y H:i') : '--';
        };

        $decodeWarnings = function ($warnings) {
            if (is_string($warnings)) {
                $decoded = json_decode($warnings, true);
                return is_array($decoded) ? $decoded : [];
            }

            return is_array($warnings) ? $warnings : [];
        };

        $hasWarning = function ($submission) use ($decodeWarnings) {
            $warnings = $decodeWarnings($submission->warnings ?? []);

            return in_array($submission->status, ['warning', 'manual_review'], true) ||
                (int) ($submission->multiple_count ?? 0) > 0 ||
                count($warnings) > 0;
        };
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard sinh viên',
                'icon' => 'school',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-sky-100 opacity-70 blur-2xl dark:bg-sky-900/40"></div>

                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                            <x-icon name="school" class="text-[26px]" />
                        </div>

                        <div class="min-w-0">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                    <x-icon name="verified" class="text-[14px]" />
                                    OptiMark OMR
                                </span>

                                <span
                                    class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    Kết quả đã công bố
                                </span>
                            </div>

                            <h1 class="truncate text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                                Xin chào, {{ auth()->user()->name }}
                            </h1>

                            <p class="mt-1 max-w-[780px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                Theo dõi điểm các bài thi đã được giảng viên công bố. Hệ thống chỉ hiển thị kết quả thuộc
                                đúng tài khoản sinh viên của bạn.
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        @if ($canViewStudentScore)
                            <a href="{{ route('student.results.index') }}" class="app-btn-primary">
                                <x-icon name="analytics" class="text-[15px]" />
                                Xem kết quả
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if (!$schoolStudent)
            <section
                class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-[12px] leading-6 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="flex items-start gap-2">
                    <x-icon name="warning" class="mt-0.5 text-[18px]" />

                    <div>
                        <div class="font-bold">Tài khoản chưa liên kết hồ sơ sinh viên</div>
                        <div class="mt-0.5 text-[11px]">
                            Vui lòng liên hệ quản trị viên để liên kết tài khoản với Kho sinh viên.
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                MSSV
                            </div>

                            <div
                                class="mt-1 truncate font-mono text-[15px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $schoolStudent->student_code ?: '--' }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <x-icon name="badge" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $schoolStudent->full_name ?: auth()->user()->name }}
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Bài đã công bố
                            </div>

                            <div class="mt-1 text-[24px] font-extrabold text-sky-700 dark:text-sky-300">
                                {{ number_format($publishedCount) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                            <x-icon name="fact_check" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Được phép xem điểm
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Điểm trung bình
                            </div>

                            <div class="mt-1 text-[24px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ $scoreText($averageScore) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <x-icon name="monitoring" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Tính trên bài đã công bố
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Điểm cao nhất
                            </div>

                            <div class="mt-1 text-[24px] font-extrabold text-amber-700 dark:text-amber-300">
                                {{ $scoreText($bestSubmission?->score) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                            <x-icon name="military_tech" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $bestSubmission?->exam?->subject_code ?: 'Chưa có dữ liệu' }}
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Điểm thấp nhất
                            </div>

                            <div class="mt-1 text-[24px] font-extrabold text-red-700 dark:text-red-300">
                                {{ $scoreText($lowestSubmission?->score) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300">
                            <x-icon name="trending_down" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $lowestSubmission?->exam?->subject_code ?: 'Chưa có dữ liệu' }}
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Cảnh báo
                            </div>

                            <div class="mt-1 text-[24px] font-extrabold text-orange-700 dark:text-orange-300">
                                {{ number_format($warningCount) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300">
                            <x-icon name="warning" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Tô đôi: {{ number_format($multipleCount) }}
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_340px]">
                <div class="space-y-4">
                    <section class="app-card overflow-hidden ui-reveal">
                        <div class="app-card-header">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2
                                        class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                        <x-icon name="history" class="text-[17px] text-sky-700 dark:text-sky-300" />
                                        Kết quả gần đây
                                    </h2>

                                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        5 bài thi mới nhất đã được công bố.
                                    </p>
                                </div>

                                @if ($canViewStudentScore)
                                    <a href="{{ route('student.results.index') }}"
                                        class="inline-flex h-8 w-fit items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                        Xem tất cả
                                        <x-icon name="arrow_forward" class="text-[14px]" />
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="app-card-body">
                            @if ($publishedSubmissions->count() > 0)
                                <div class="hidden max-h-[60vh] overflow-auto rounded-lg border border-slate-100 md:block dark:border-slate-800">
                                    <table class="w-full min-w-[860px] table-fixed text-left text-[10px]">
                                        <colgroup>
                                            <col class="w-[12%]">
                                            <col class="w-[28%]">
                                            <col class="w-[11%] hidden md:table-column">
                                            <col class="w-[10%] hidden md:table-column">
                                            <col class="w-[13%] hidden md:table-column">
                                            <col class="w-[9%]">
                                            <col class="w-[10%] hidden md:table-column">
                                            <col class="w-[7%]">
                                        </colgroup>

                                        <thead
                                            class="sticky top-0 z-10 bg-slate-50 text-[9px] uppercase text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)] dark:bg-slate-950 dark:text-slate-400">
                                            <tr>
                                                <th class="px-2 py-2">Mã HP</th>
                                                <th class="px-2 py-2">Học phần</th>
                                                <th class="px-2 py-2 col-secondary">Nhóm</th>
                                                <th class="px-2 py-2 col-secondary">Mã đề</th>
                                                <th class="px-2 py-2 col-secondary">Công bố</th>
                                                <th class="px-2 py-2">Điểm</th>
                                                <th class="px-2 py-2 col-secondary">Cảnh báo</th>
                                                <th class="px-2 py-2 text-right">Xem</th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            @foreach ($publishedSubmissions as $submission)
                                                @php
                                                    $rowHasWarning = $hasWarning($submission);
                                                    $rowWarningLabel =
                                                        (int) ($submission->multiple_count ?? 0) > 0
                                                            ? 'Tô đôi'
                                                            : ($rowHasWarning
                                                                ? 'Có'
                                                                : 'Không');

                                                    $rowWarningClass = $rowHasWarning
                                                        ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'
                                                        : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300';
                                                @endphp

                                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                                    <td
                                                        class="px-2 py-2 align-top font-mono font-bold text-slate-700 dark:text-slate-200">
                                                        {{ $submission->exam?->subject_code ?: '--' }}
                                                    </td>

                                                    <td class="px-2 py-2 align-top">
                                                        <div class="line-clamp-2 font-bold text-slate-900 dark:text-slate-100"
                                                            title="{{ $submission->exam?->subject_name }}">
                                                            {{ $submission->exam?->subject_name ?: '--' }}
                                                        </div>

                                                        <div
                                                            class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400">
                                                            {{ $submission->exam?->semester ?: '--' }} ·
                                                            {{ $submission->exam?->school_year ?: '--' }}
                                                        </div>
                                                    </td>

                                                    <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300 col-secondary">
                                                        <div class="truncate"
                                                            title="{{ $submission->examGroup?->group_name }}">
                                                            {{ $submission->examGroup?->group_name ?: '--' }}
                                                        </div>
                                                    </td>

                                                    <td
                                                        class="px-2 py-2 align-top font-mono font-bold text-sky-700 dark:text-sky-300 col-secondary">
                                                        {{ $submission->examCode?->code ?: '--' }}
                                                    </td>

                                                    <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300 col-secondary">
                                                        {{ $shortDate($submission->examGroup?->results_published_at) }}
                                                    </td>

                                                    <td class="px-2 py-2 align-top">
                                                        <span
                                                            class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-extrabold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                            {{ $scoreText($submission->score) }}
                                                        </span>
                                                    </td>

                                                    <td class="px-2 py-2 align-top col-secondary">
                                                        <span
                                                            class="inline-flex rounded-lg border px-2 py-1 text-[9px] font-bold {{ $rowWarningClass }}">
                                                            {{ $rowWarningLabel }}
                                                        </span>
                                                    </td>

                                                    <td class="px-2 py-2 text-right align-top">
                                                        @if ($canViewStudentScore)
                                                            <a href="{{ route('student.results.show', $submission) }}"
                                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-white text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300"
                                                                title="Xem chi tiết">
                                                                <x-icon name="visibility" class="text-[14px]" />
                                                            </a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="space-y-2 md:hidden">
                                    @foreach ($publishedSubmissions as $submission)
                                        @php
                                            $rowHasWarning = $hasWarning($submission);
                                            $rowWarningLabel =
                                                (int) ($submission->multiple_count ?? 0) > 0
                                                    ? 'Tô đôi'
                                                    : ($rowHasWarning ? 'Có cảnh báo' : 'Không cảnh báo');
                                            $rowWarningClass = $rowHasWarning
                                                ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'
                                                : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300';
                                        @endphp

                                        <div
                                            class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <div class="text-[13px] font-bold leading-snug text-slate-900 dark:text-slate-100">
                                                        {{ $submission->exam?->subject_name ?: '--' }}
                                                    </div>
                                                    <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                                        {{ $submission->exam?->subject_code ?: '--' }}
                                                        · Mã đề {{ $submission->examCode?->code ?: '--' }}
                                                    </div>
                                                </div>

                                                <span
                                                    class="inline-flex shrink-0 items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[14px] font-extrabold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    {{ $scoreText($submission->score) }}
                                                </span>
                                            </div>

                                            <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                                <span
                                                    class="inline-flex rounded-lg border px-2 py-0.5 text-[10px] font-bold {{ $rowWarningClass }}">
                                                    {{ $rowWarningLabel }}
                                                </span>

                                                @if ($canViewStudentScore)
                                                    <a href="{{ route('student.results.show', $submission) }}"
                                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-200 bg-white px-2.5 text-[11px] font-semibold text-sky-700 hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                                                        <x-icon name="visibility" class="text-[14px]" />
                                                        Xem
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div
                                    class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                                    <div
                                        class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                        <x-icon name="analytics" class="text-[24px]" />
                                    </div>

                                    <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                        Chưa có kết quả được công bố
                                    </div>

                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Kết quả sẽ xuất hiện tại đây sau khi giảng viên công bố điểm.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <aside class="space-y-4">
                    <section class="app-card p-4 ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <x-icon name="person" class="text-[17px] text-emerald-700 dark:text-emerald-300" />
                            Hồ sơ sinh viên
                        </h2>

                        <div class="mt-3 space-y-2 text-[11px]">
                            <div
                                class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <span class="text-slate-500 dark:text-slate-400">Họ tên</span>
                                <span class="truncate font-bold text-slate-900 dark:text-slate-100">
                                    {{ $schoolStudent->full_name ?: '--' }}
                                </span>
                            </div>

                            <div
                                class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <span class="text-slate-500 dark:text-slate-400">Lớp</span>
                                <span class="truncate font-bold text-slate-900 dark:text-slate-100">
                                    {{ $schoolStudent->class_code ?: $schoolStudent->class_name ?: '--' }}
                                </span>
                            </div>

                            <div
                                class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <span class="text-slate-500 dark:text-slate-400">Tình trạng</span>
                                <span
                                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    {{ $schoolStudent->student_status ?: 'Đang học' }}
                                </span>
                            </div>

                            <div
                                class="flex items-center justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <span class="text-slate-500 dark:text-slate-400">Email</span>
                                <span class="truncate font-bold text-slate-900 dark:text-slate-100">
                                    {{ auth()->user()->email }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500 dark:text-slate-400">Kết quả</span>
                                <span class="font-bold text-sky-700 dark:text-sky-300">
                                    {{ number_format($publishedCount) }} bài
                                </span>
                            </div>
                        </div>
                    </section>

                    <section class="app-card p-4 ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <x-icon name="event_available" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Bài thi gần nhất
                        </h2>

                        @if ($latestSubmission)
                            <div
                                class="mt-3 rounded-lg border border-sky-200 bg-sky-50 p-3 dark:border-sky-900 dark:bg-sky-950/40">
                                <div class="font-mono text-[10px] font-bold text-sky-700 dark:text-sky-300">
                                    {{ $latestSubmission->exam?->subject_code ?: '--' }}
                                </div>

                                <div
                                    class="mt-1 line-clamp-2 text-[12px] font-extrabold text-slate-900 dark:text-slate-100">
                                    {{ $latestSubmission->exam?->subject_name ?: '--' }}
                                </div>

                                <div
                                    class="mt-2 flex items-center justify-between gap-2 text-[10px] text-slate-600 dark:text-slate-300">
                                    <span>{{ $shortDate($latestSubmission->examGroup?->results_published_at) }}</span>
                                    <span class="font-bold text-sky-700 dark:text-sky-300">
                                        {{ $scoreText($latestSubmission->score) }}
                                    </span>
                                </div>

                                @if ($canViewStudentScore)
                                    <a href="{{ route('student.results.show', $latestSubmission) }}"
                                        class="mt-3 inline-flex h-8 w-full items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white hover:bg-sky-700">
                                        <x-icon name="visibility" class="text-[15px]" />
                                        Xem chi tiết
                                    </a>
                                @endif
                            </div>
                        @else
                            <div
                                class="mt-3 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                                Chưa có bài thi được công bố.
                            </div>
                        @endif
                    </section>

                    <section class="app-card p-4 ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <x-icon name="tips_and_updates" class="text-[17px] text-amber-700 dark:text-amber-300" />
                            Ghi chú
                        </h2>

                        <div class="mt-3 space-y-2 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                            <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950">
                                Điểm chỉ hiển thị sau khi giảng viên công bố.
                            </div>

                            <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950">
                                Nếu không thấy kết quả, hãy kiểm tra đúng tài khoản MSSV hoặc liên hệ giảng viên/quản trị
                                viên.
                            </div>

                            <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950">
                                Câu tô đôi được tính là cảnh báo và không cộng điểm cho câu đó.
                            </div>
                        </div>
                    </section>
                </aside>
            </section>
        @endif
    </div>
@endsection

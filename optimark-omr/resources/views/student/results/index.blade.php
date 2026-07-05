@extends('layouts.app')

@section('page_title', 'Kết quả của tôi')

@section('content')
    @php
        $canViewStudentScore = auth()->user()?->hasPermission('student.score.view') ?? false;
    @endphp
    @php
        $summary = $summary ?? [
            'total' => 0,
            'average_score' => null,
            'max_score' => null,
            'warning_count' => 0,
            'latest_submission' => null,
        ];

        $filters = $filters ?? [
            'keyword' => request('keyword', ''),
            'semester' => request('semester', ''),
            'school_year' => request('school_year', ''),
            'warning_status' => request('warning_status', ''),
        ];

        $filterOptions = $filterOptions ?? [
            'semesters' => collect(),
            'school_years' => collect(),
        ];

        $hasActiveFilters =
            filled($filters['keyword'] ?? '') ||
            filled($filters['semester'] ?? '') ||
            filled($filters['school_year'] ?? '') ||
            filled($filters['warning_status'] ?? '');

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
                'label' => 'Student Dashboard',
                'url' => route('student.dashboard'),
                'icon' => 'school',
            ],
            [
                'label' => 'Kết quả',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-sky-100 opacity-70 blur-2xl dark:bg-sky-900/40"></div>

                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                <x-icon name="analytics" class="text-[14px]" />
                                Student Results
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Chỉ hiển thị kết quả đã công bố
                            </span>
                        </div>

                        <h1 class="text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            Kết quả của tôi
                        </h1>

                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Theo dõi điểm các bài thi đã được giảng viên công bố. Dữ liệu được giới hạn theo tài khoản sinh
                            viên đang đăng nhập.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <a href="{{ route('student.dashboard') }}" class="app-btn-secondary">
                            <x-icon name="dashboard" class="text-[15px]" />
                            Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </section>

        @if (!$schoolStudent)
            <section
                class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-[12px] leading-6 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="flex items-start gap-2">
                    <x-icon name="warning" class="mt-0.5 text-[18px]" />
                    <div>
                        <div class="font-bold">Tài khoản chưa liên kết với Kho sinh viên</div>
                        <div class="mt-0.5 text-[11px]">
                            Vui lòng liên hệ quản trị viên để liên kết tài khoản với hồ sơ sinh viên trước khi xem kết quả.
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Bài đã công bố
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-sky-700 dark:text-sky-300">
                                {{ number_format($summary['total'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                            <x-icon name="fact_check" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        MSSV {{ $schoolStudent->student_code ?: '--' }}
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Điểm trung bình
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ $summary['average_score'] !== null ? number_format((float) $summary['average_score'], 2) : '--' }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <x-icon name="monitoring" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Tính trên các kết quả đã công bố
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Điểm cao nhất
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-amber-700 dark:text-amber-300">
                                {{ $summary['max_score'] !== null ? number_format((float) $summary['max_score'], 2) : '--' }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                            <x-icon name="military_tech" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $summary['latest_submission']?->exam?->subject_name ?: 'Chưa có dữ liệu' }}
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Có cảnh báo
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-orange-700 dark:text-orange-300">
                                {{ number_format($summary['warning_count'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300">
                            <x-icon name="warning" class="text-[20px]" />
                        </div>
                    </div>

                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Gồm bài có cảnh báo hoặc tô đôi
                    </div>
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <x-icon name="filter_alt" class="text-[17px] text-sky-700 dark:text-sky-300" />
                                Bộ lọc kết quả
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Tìm nhanh theo học phần, học kỳ, năm học hoặc trạng thái cảnh báo.
                            </p>
                        </div>

                        @if ($hasActiveFilters)
                            @if ($canViewStudentScore)
                                <a href="{{ route('student.results.index') }}"
                                    class="inline-flex h-8 w-fit items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                    <x-icon name="close" class="text-[15px]" />
                                    Xóa lọc
                                </a>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="app-card-body">
                    <form method="GET" action="{{ route('student.results.index') }}" data-auto-filter="student-results-filter"
                        data-results-target="#student-results-results"
                        class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-[minmax(0,1.4fr)_180px_180px_180px_120px]">
                        <div>
                            <label for="keyword"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tìm kiếm
                            </label>
                            <input id="keyword" name="keyword" type="text" value="{{ $filters['keyword'] ?? '' }}"
                                class="app-input" placeholder="Mã môn, tên môn, mã đề, nhóm thi...">
                        </div>

                        <div>
                            <label for="semester"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Học kỳ
                            </label>
                            <select id="semester" name="semester" class="app-select">
                                <option value="">Tất cả</option>
                                @foreach ($filterOptions['semesters'] ?? [] as $semester)
                                    <option value="{{ $semester }}" @selected(($filters['semester'] ?? '') === (string) $semester)>
                                        {{ $semester }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="school_year"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Năm học
                            </label>
                            <select id="school_year" name="school_year" class="app-select">
                                <option value="">Tất cả</option>
                                @foreach ($filterOptions['school_years'] ?? [] as $schoolYear)
                                    <option value="{{ $schoolYear }}" @selected(($filters['school_year'] ?? '') === (string) $schoolYear)>
                                        {{ $schoolYear }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="warning_status"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Cảnh báo
                            </label>
                            <select id="warning_status" name="warning_status" class="app-select">
                                <option value="">Tất cả</option>
                                <option value="has_warnings" @selected(($filters['warning_status'] ?? '') === 'has_warnings')>
                                    Có cảnh báo
                                </option>
                                <option value="no_warnings" @selected(($filters['warning_status'] ?? '') === 'no_warnings')>
                                    Không cảnh báo
                                </option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <a href="{{ route('student.results.index') }}"
                                class="inline-flex h-10 w-full items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                <x-icon name="close" class="text-[15px]" />
                                Xóa lọc
                            </a>
                        </div>
                    </form>
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <x-icon name="list_alt" class="text-[17px] text-slate-600 dark:text-slate-300" />
                                Danh sách kết quả
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Hiển thị {{ number_format($submissions->total()) }} kết quả phù hợp.
                            </p>
                        </div>

                        @if ($hasActiveFilters)
                            <span
                                class="inline-flex w-fit items-center rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                Đang lọc
                            </span>
                        @endif
                    </div>
                </div>

                <div id="student-results-results" class="app-card-body">
                    @if ($submissions->count() > 0)
                        <div class="hidden max-h-[70vh] overflow-auto rounded-lg border border-slate-100 md:block dark:border-slate-800">
                            <table class="w-full min-w-[980px] table-fixed text-left text-[10px]">
                                <colgroup>
                                    <col class="hidden w-[12%] md:table-column">
                                    <col class="w-[25%]">
                                    <col class="hidden w-[12%] md:table-column">
                                    <col class="hidden w-[9%] md:table-column">
                                    <col class="hidden w-[10%] md:table-column">
                                    <col class="hidden w-[13%] md:table-column">
                                    <col class="w-[8%]">
                                    <col class="hidden w-[7%] md:table-column">
                                    <col class="w-[4%]">
                                </colgroup>

                                <thead
                                    class="sticky top-0 z-10 bg-slate-50 text-[9px] uppercase text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)] dark:bg-slate-950 dark:text-slate-400">
                                    <tr>
                                        <th class="col-secondary px-2 py-2">Mã HP</th>
                                        <th class="px-2 py-2">Học phần</th>
                                        <th class="col-secondary px-2 py-2">Học kỳ</th>
                                        <th class="col-secondary px-2 py-2">Nhóm</th>
                                        <th class="col-secondary px-2 py-2">Mã đề</th>
                                        <th class="col-secondary px-2 py-2">Công bố</th>
                                        <th class="px-2 py-2">Điểm</th>
                                        <th class="col-secondary px-2 py-2">Cảnh báo</th>
                                        <th class="px-2 py-2 text-right">Xem</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($submissions as $submission)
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
                                                class="col-secondary px-2 py-2 align-top font-mono font-bold text-slate-700 dark:text-slate-200">
                                                {{ $submission->exam?->subject_code ?: '--' }}
                                            </td>

                                            <td class="px-2 py-2 align-top">
                                                <div class="line-clamp-2 font-bold text-slate-900 dark:text-slate-100"
                                                    title="{{ $submission->exam?->subject_name }}">
                                                    {{ $submission->exam?->subject_name ?: '--' }}
                                                </div>
                                                <div class="mt-0.5 truncate text-[9px] text-slate-500 dark:text-slate-400">
                                                    {{ $submission->exam?->school_year ?: '--' }}
                                                </div>
                                                <div class="mt-1 flex flex-wrap items-center gap-1 md:hidden">
                                                    <span class="font-mono text-[9px] text-slate-500 dark:text-slate-400">
                                                        {{ $submission->exam?->subject_code ?: '--' }}
                                                    </span>
                                                    <span
                                                        class="inline-flex rounded-lg border px-1.5 py-0.5 text-[9px] font-bold {{ $rowWarningClass }}">
                                                        {{ $rowWarningLabel }}
                                                    </span>
                                                </div>
                                            </td>

                                            <td class="col-secondary px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                {{ $submission->exam?->semester ?: '--' }}
                                            </td>

                                            <td class="col-secondary px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                <div class="truncate" title="{{ $submission->examGroup?->group_name }}">
                                                    {{ $submission->examGroup?->group_name ?: '--' }}
                                                </div>
                                            </td>

                                            <td
                                                class="col-secondary px-2 py-2 align-top font-mono font-bold text-sky-700 dark:text-sky-300">
                                                {{ $submission->examCode?->code ?: '--' }}
                                            </td>

                                            <td class="col-secondary px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                {{ optional($submission->examGroup?->results_published_at)->format('d/m/Y H:i') ?: '--' }}
                                            </td>

                                            <td class="px-2 py-2 align-top">
                                                <span
                                                    class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-extrabold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                                                </span>
                                            </td>

                                            <td class="col-secondary px-2 py-2 align-top">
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
                            @foreach ($submissions as $submission)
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
                                            {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                                        </span>
                                    </div>

                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span>{{ $submission->exam?->semester ?: '--' }} · {{ $submission->exam?->school_year ?: '--' }}</span>
                                        <span class="truncate">{{ $submission->examGroup?->group_name ?: '--' }}</span>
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

                        <div class="mt-3">
                            {{ $submissions->links() }}
                        </div>
                    @else
                        <div
                            class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                            <div
                                class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                <x-icon name="analytics" class="text-[24px]" />
                            </div>

                            <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                {{ $hasActiveFilters ? 'Không tìm thấy kết quả phù hợp' : 'Chưa có kết quả được công bố' }}
                            </div>

                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $hasActiveFilters
                                    ? 'Thử đổi từ khóa hoặc bỏ bớt điều kiện lọc.'
                                    : 'Kết quả sẽ xuất hiện tại đây sau khi giảng viên công bố điểm.' }}
                            </p>

                            @if ($hasActiveFilters)
                                @if ($canViewStudentScore)
                                    <a href="{{ route('student.results.index') }}"
                                        class="mt-3 inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                        <x-icon name="close" class="text-[15px]" />
                                        Xóa bộ lọc
                                    </a>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </div>
@endsection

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
                <div class="absolute right-0 top-0 h-24 w-24 bg-blue-100 opacity-70 blur-2xl dark:bg-blue-900/40"></div>

                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">analytics</span>
                                Student Results
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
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
                            <span class="material-symbols-outlined text-[15px]">dashboard</span>
                            Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </section>

        @if (!$schoolStudent)
            <section
                class="rounded-[2px] border border-amber-200 bg-amber-50 p-4 text-[12px] leading-6 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="flex items-start gap-2">
                    <span class="material-symbols-outlined mt-0.5 text-[18px]">warning</span>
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
                            <div class="mt-1 text-[24px] font-extrabold text-blue-700 dark:text-blue-300">
                                {{ number_format($summary['total'] ?? 0) }}
                            </div>
                        </div>

                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[20px]">fact_check</span>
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
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[20px]">monitoring</span>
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
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                            <span class="material-symbols-outlined text-[20px]">military_tech</span>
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
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300">
                            <span class="material-symbols-outlined text-[20px]">warning</span>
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
                                <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                    filter_alt
                                </span>
                                Bộ lọc kết quả
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Tìm nhanh theo học phần, học kỳ, năm học hoặc trạng thái cảnh báo.
                            </p>
                        </div>

                        @if ($hasActiveFilters)
                            @if ($canViewStudentScore)
                                <a href="{{ route('student.results.index') }}"
                                    class="inline-flex h-8 w-fit items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                    <span class="material-symbols-outlined text-[15px]">close</span>
                                    Xóa lọc
                                </a>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="app-card-body">
                    <form method="GET" action="{{ route('student.results.index') }}"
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

                        <div class="flex items-end gap-2">
                            <button type="submit" class="app-btn-primary h-10 w-full">
                                <span class="material-symbols-outlined text-[15px]">search</span>
                                Lọc
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">
                                    list_alt
                                </span>
                                Danh sách kết quả
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Hiển thị {{ number_format($submissions->total()) }} kết quả phù hợp.
                            </p>
                        </div>

                        @if ($hasActiveFilters)
                            <span
                                class="inline-flex w-fit items-center rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                Đang lọc
                            </span>
                        @endif
                    </div>
                </div>

                <div class="app-card-body">
                    @if ($submissions->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[980px] table-fixed text-left text-[10px]">
                                <colgroup>
                                    <col class="w-[12%]">
                                    <col class="w-[25%]">
                                    <col class="w-[12%]">
                                    <col class="w-[9%]">
                                    <col class="w-[10%]">
                                    <col class="w-[13%]">
                                    <col class="w-[8%]">
                                    <col class="w-[7%]">
                                    <col class="w-[4%]">
                                </colgroup>

                                <thead
                                    class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                    <tr>
                                        <th class="px-2 py-2">Mã HP</th>
                                        <th class="px-2 py-2">Học phần</th>
                                        <th class="px-2 py-2">Học kỳ</th>
                                        <th class="px-2 py-2">Nhóm</th>
                                        <th class="px-2 py-2">Mã đề</th>
                                        <th class="px-2 py-2">Công bố</th>
                                        <th class="px-2 py-2">Điểm</th>
                                        <th class="px-2 py-2">Cảnh báo</th>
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
                                                class="px-2 py-2 align-top font-mono font-bold text-slate-700 dark:text-slate-200">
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
                                            </td>

                                            <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                {{ $submission->exam?->semester ?: '--' }}
                                            </td>

                                            <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                <div class="truncate" title="{{ $submission->examGroup?->group_name }}">
                                                    {{ $submission->examGroup?->group_name ?: '--' }}
                                                </div>
                                            </td>

                                            <td
                                                class="px-2 py-2 align-top font-mono font-bold text-blue-700 dark:text-blue-300">
                                                {{ $submission->examCode?->code ?: '--' }}
                                            </td>

                                            <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                {{ optional($submission->examGroup?->results_published_at)->format('d/m/Y H:i') ?: '--' }}
                                            </td>

                                            <td class="px-2 py-2 align-top">
                                                <span
                                                    class="inline-flex rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-extrabold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2 align-top">
                                                <span
                                                    class="inline-flex rounded-[2px] border px-2 py-1 text-[9px] font-bold {{ $rowWarningClass }}">
                                                    {{ $rowWarningLabel }}
                                                </span>
                                            </td>

                                            <td class="px-2 py-2 text-right align-top">
                                                @if ($canViewStudentScore)
                                                    <a href="{{ route('student.results.show', $submission) }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-blue-200 bg-white text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300"
                                                        title="Xem chi tiết">
                                                        <span
                                                            class="material-symbols-outlined text-[14px]">visibility</span>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $submissions->links() }}
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                            <div
                                class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                <span class="material-symbols-outlined text-[24px]">analytics</span>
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
                                        class="mt-3 inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                        <span class="material-symbols-outlined text-[15px]">close</span>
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

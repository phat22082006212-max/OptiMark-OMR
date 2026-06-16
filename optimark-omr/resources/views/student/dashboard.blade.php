@extends('layouts.app')

@section('page_title', 'Dashboard sinh viên')

@section('content')
    @php
        $publishedSubmissions = $publishedSubmissions ?? collect();
        $publishedCount = $publishedCount ?? 0;
        $averageScore = $averageScore ?? null;
        $bestSubmission = $bestSubmission ?? null;
        $latestSubmission = $latestSubmission ?? null;
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard sinh viên',
                'icon' => 'school',
            ],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative p-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-blue-100 opacity-70 blur-2xl dark:bg-blue-900/40"></div>

                <div class="relative flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[24px]">school</span>
                        </div>

                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                OptiMark OMR
                            </div>

                            <h1 class="mt-1 truncate text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                                Xin chào, {{ auth()->user()->name }}
                            </h1>

                            <p class="mt-1 text-[12px] leading-5 text-slate-600 dark:text-slate-300">
                                Theo dõi các kết quả đã được giảng viên công bố. Bạn chỉ xem được bài thi thuộc tài khoản
                                sinh viên của mình.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('student.results.index') }}" class="app-btn-primary">
                            <span class="material-symbols-outlined text-[15px]">analytics</span>
                            Xem kết quả
                        </a>
                    </div>
                </div>
            </div>
        </section>

        @if (!$schoolStudent)
            <section
                class="rounded-[2px] border border-amber-200 bg-amber-50 px-4 py-3 text-[12px] leading-6 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="flex items-start gap-2">
                    <span class="material-symbols-outlined mt-0.5 text-[18px]">warning</span>
                    <div>
                        <div class="font-bold">Tài khoản chưa liên kết hồ sơ sinh viên</div>
                        <div class="mt-0.5 text-[11px]">
                            Vui lòng liên hệ quản trị viên để liên kết tài khoản với Kho sinh viên.
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                MSSV
                            </div>
                            <div class="mt-1 font-mono text-[15px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $schoolStudent->student_code ?: '--' }}
                            </div>
                        </div>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-slate-100 text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <span class="material-symbols-outlined text-[20px]">badge</span>
                        </div>
                    </div>
                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $schoolStudent->full_name ?: auth()->user()->name }}
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Kết quả đã công bố
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-blue-700 dark:text-blue-300">
                                {{ number_format($publishedCount) }}
                            </div>
                        </div>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[20px]">fact_check</span>
                        </div>
                    </div>
                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Bài thi đã được phép xem điểm
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Điểm trung bình
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ $averageScore !== null ? number_format((float) $averageScore, 2) : '--' }}
                            </div>
                        </div>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[20px]">monitoring</span>
                        </div>
                    </div>
                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                        Tính trên kết quả đã công bố
                    </div>
                </div>

                <div class="app-card p-3 ui-reveal">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Điểm cao nhất
                            </div>
                            <div class="mt-1 text-[24px] font-extrabold text-amber-700 dark:text-amber-300">
                                {{ $bestSubmission?->score !== null ? number_format((float) $bestSubmission->score, 2) : '--' }}
                            </div>
                        </div>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                            <span class="material-symbols-outlined text-[20px]">military_tech</span>
                        </div>
                    </div>
                    <div class="mt-2 truncate text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $bestSubmission?->exam?->subject_name ?: 'Chưa có dữ liệu' }}
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
                <div class="app-card overflow-hidden ui-reveal">
                    <div class="app-card-header">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h2
                                    class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                    <span
                                        class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">history</span>
                                    Kết quả gần đây
                                </h2>
                                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    Các bài thi mới nhất đã được công bố.
                                </p>
                            </div>

                            <a href="{{ route('student.results.index') }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                Xem tất cả
                                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>

                    <div class="app-card-body">
                        @if ($publishedSubmissions->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[760px] table-fixed text-left text-[10px]">
                                    <colgroup>
                                        <col class="w-[15%]">
                                        <col class="w-[31%]">
                                        <col class="w-[13%]">
                                        <col class="w-[11%]">
                                        <col class="w-[13%]">
                                        <col class="w-[10%]">
                                        <col class="w-[7%]">
                                    </colgroup>

                                    <thead
                                        class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                        <tr>
                                            <th class="px-2 py-2">Mã HP</th>
                                            <th class="px-2 py-2">Học phần</th>
                                            <th class="px-2 py-2">Nhóm</th>
                                            <th class="px-2 py-2">Mã đề</th>
                                            <th class="px-2 py-2">Thời gian</th>
                                            <th class="px-2 py-2">Điểm</th>
                                            <th class="px-2 py-2 text-right">Xem</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach ($publishedSubmissions as $submission)
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                                <td
                                                    class="px-2 py-2 align-top font-mono font-bold text-slate-700 dark:text-slate-200">
                                                    {{ $submission->exam?->subject_code ?: '--' }}
                                                </td>

                                                <td class="px-2 py-2 align-top">
                                                    <div class="line-clamp-2 font-bold text-slate-900 dark:text-slate-100">
                                                        {{ $submission->exam?->subject_name ?: '--' }}
                                                    </div>
                                                </td>

                                                <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                    {{ $submission->examGroup?->group_name ?: '--' }}
                                                </td>

                                                <td
                                                    class="px-2 py-2 align-top font-mono font-bold text-blue-700 dark:text-blue-300">
                                                    {{ $submission->examCode?->code ?: '--' }}
                                                </td>

                                                <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                                    {{ optional($submission->graded_at)->format('d/m/Y H:i') ?: '--' }}
                                                </td>

                                                <td class="px-2 py-2 align-top">
                                                    <span
                                                        class="inline-flex rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-extrabold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                        {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                                                    </span>
                                                </td>

                                                <td class="px-2 py-2 text-right align-top">
                                                    <a href="{{ route('student.results.show', $submission) }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-blue-200 bg-white text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                                                        <span
                                                            class="material-symbols-outlined text-[14px]">visibility</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div
                                class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                                <div
                                    class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                                    <span class="material-symbols-outlined text-[24px]">analytics</span>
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
                </div>

                <aside class="space-y-4">
                    <div class="app-card p-4 ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <span
                                class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">person</span>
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
                                    class="rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    {{ $schoolStudent->student_status ?: 'Đang học' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500 dark:text-slate-400">Email</span>
                                <span class="truncate font-bold text-slate-900 dark:text-slate-100">
                                    {{ auth()->user()->email }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="app-card p-4 ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            <span
                                class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">tips_and_updates</span>
                            Ghi chú
                        </h2>

                        <div class="mt-3 space-y-2 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                            <div class="rounded-[2px] bg-slate-50 p-3 dark:bg-slate-950">
                                Điểm chỉ hiển thị sau khi giảng viên công bố.
                            </div>

                            <div class="rounded-[2px] bg-slate-50 p-3 dark:bg-slate-950">
                                Nếu không thấy kết quả, hãy kiểm tra đúng tài khoản MSSV hoặc liên hệ giảng viên/quản trị
                                viên.
                            </div>
                        </div>
                    </div>
                </aside>
            </section>
        @endif
    </div>
@endsection


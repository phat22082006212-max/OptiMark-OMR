@extends('layouts.app')

@section('page_title', 'Kết quả của tôi')

@section('content')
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

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <h1 class="flex items-center gap-2 text-[16px] font-extrabold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-300">analytics</span>
                    Kết quả của tôi
                </h1>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Chỉ hiển thị các bài thi thuộc nhóm đã được giảng viên công bố điểm.
                </p>
            </div>

            <div class="app-card-body">
                @if (!$schoolStudent)
                    <div class="rounded-[2px] border border-amber-200 bg-amber-50 p-4 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        Tài khoản của bạn chưa được liên kết với Kho sinh viên. Vui lòng liên hệ quản trị viên.
                    </div>
                @elseif ($submissions->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[860px] table-fixed text-left text-[10px]">
                            <colgroup>
                                <col class="w-[16%]">
                                <col class="w-[28%]">
                                <col class="w-[16%]">
                                <col class="w-[10%]">
                                <col class="w-[14%]">
                                <col class="w-[10%]">
                                <col class="w-[6%]">
                            </colgroup>
                            <thead class="bg-slate-50 text-[9px] uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-2">Mã học phần</th>
                                    <th class="px-2 py-2">Học phần</th>
                                    <th class="px-2 py-2">Nhóm thi</th>
                                    <th class="px-2 py-2">Mã đề</th>
                                    <th class="px-2 py-2">Thời gian chấm</th>
                                    <th class="px-2 py-2">Điểm</th>
                                    <th class="px-2 py-2 text-right">Xem</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($submissions as $submission)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-950">
                                        <td class="px-2 py-2 align-top font-mono font-bold text-slate-700 dark:text-slate-200">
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
                                        <td class="px-2 py-2 align-top font-mono font-bold text-blue-700 dark:text-blue-300">
                                            {{ $submission->examCode?->code ?: '--' }}
                                        </td>
                                        <td class="px-2 py-2 align-top text-slate-600 dark:text-slate-300">
                                            {{ optional($submission->graded_at)->format('d/m/Y H:i') ?: '--' }}
                                        </td>
                                        <td class="px-2 py-2 align-top">
                                            <span class="inline-flex rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-extrabold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                                            </span>
                                        </td>
                                        <td class="px-2 py-2 text-right align-top">
                                            <a href="{{ route('student.results.show', $submission) }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] border border-blue-200 bg-white text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                                                <span class="material-symbols-outlined text-[14px]">visibility</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if (method_exists($submissions, 'links'))
                        <div class="mt-3">
                            {{ $submissions->links() }}
                        </div>
                    @endif
                @else
                    <div class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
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
        </section>
    </div>
@endsection

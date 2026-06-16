@extends('layouts.app')

@section('page_title', 'Chi tiết kết quả')

@section('content')
    @php
        $exam = $submission->exam;
        $group = $submission->examGroup;
        $examCode = $submission->examCode;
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
                'url' => route('student.results.index'),
            ],
            [
                'label' => $exam?->subject_code ?: 'Chi tiết',
            ],
        ]" />

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <h1 class="flex items-center gap-2 text-[16px] font-extrabold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-300">fact_check</span>
                    Chi tiết kết quả
                </h1>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Hệ thống chỉ hiển thị kết quả bài làm của tài khoản đang đăng nhập.
                </p>
            </div>

            <div class="app-card-body space-y-4">
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_220px]">
                    <div class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Học phần</div>
                        <div class="mt-1 text-[15px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ $exam?->subject_name ?: '--' }}
                        </div>
                        <div class="mt-1 font-mono text-[11px] font-bold text-blue-700 dark:text-blue-300">
                            {{ $exam?->subject_code ?: '--' }}
                        </div>
                    </div>

                    <div class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                        <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Điểm</div>
                        <div class="mt-1 text-[28px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                        </div>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <dt class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Nhóm thi</dt>
                        <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                            {{ $group?->group_name ?: '--' }}
                        </dd>
                    </div>
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <dt class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Mã đề</dt>
                        <dd class="mt-1 font-mono text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                            {{ $examCode?->code ?: '--' }}
                        </dd>
                    </div>
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <dt class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">MSSV</dt>
                        <dd class="mt-1 font-mono text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                            {{ $submission->student_code ?: '--' }}
                        </dd>
                    </div>
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <dt class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Thời gian chấm</dt>
                        <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                            {{ optional($submission->graded_at)->format('d/m/Y H:i') ?: '--' }}
                        </dd>
                    </div>
                </dl>

                <section class="grid grid-cols-2 gap-2 md:grid-cols-4">
                    <div class="rounded-[2px] border border-emerald-200 bg-white p-3 dark:border-emerald-900 dark:bg-slate-900">
                        <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Đúng</div>
                        <div class="mt-1 text-[20px] font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ $submission->correct_count ?? 0 }}
                        </div>
                    </div>
                    <div class="rounded-[2px] border border-red-200 bg-white p-3 dark:border-red-900 dark:bg-slate-900">
                        <div class="text-[10px] font-bold uppercase text-red-700 dark:text-red-300">Sai</div>
                        <div class="mt-1 text-[20px] font-extrabold text-red-700 dark:text-red-300">
                            {{ $submission->wrong_count ?? 0 }}
                        </div>
                    </div>
                    <div class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Trống</div>
                        <div class="mt-1 text-[20px] font-extrabold text-slate-700 dark:text-slate-200">
                            {{ $submission->blank_count ?? 0 }}
                        </div>
                    </div>
                    <div class="rounded-[2px] border border-amber-200 bg-white p-3 dark:border-amber-900 dark:bg-slate-900">
                        <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">Tô đôi</div>
                        <div class="mt-1 text-[20px] font-extrabold text-amber-700 dark:text-amber-300">
                            {{ $submission->multiple_count ?? 0 }}
                        </div>
                    </div>
                </section>

                <div class="flex justify-end">
                    <a href="{{ route('student.results.index') }}" class="app-btn-secondary">
                        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                        Quay lại
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection

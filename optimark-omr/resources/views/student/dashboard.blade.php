@extends('layouts.app')

@section('page_title', 'Student Dashboard')

@section('content')
    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Student Dashboard',
                'icon' => 'school',
            ],
        ]" />

        <section class="app-card ui-reveal">
            <div class="app-card-body">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                        <span class="material-symbols-outlined text-[22px]">school</span>
                    </div>

                    <div class="min-w-0">
                        <h1 class="text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                            Student Dashboard
                        </h1>

                        <p class="mt-1 text-[12px] leading-6 text-slate-600 dark:text-slate-300">
                            Chức năng dành cho sinh viên đang được mở rộng. Hiện tại hệ thống tập trung vào quản trị kho
                            sinh viên, thiết lập kỳ thi, chấm bài và tổng hợp kết quả.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

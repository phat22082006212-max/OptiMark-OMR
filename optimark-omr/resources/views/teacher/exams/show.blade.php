@extends('layouts.app')

@section('page_title', 'Chi tiết kỳ thi')

@section('content')
    @php
        $statusMap = [
            'draft' => ['Nháp', 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'],
            'ready' => ['Sẵn sàng', 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300'],
            'grading' => ['Đang chấm', 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300'],
            'reviewing' => ['Cần kiểm tra', 'bg-orange-50 text-orange-700 dark:bg-orange-950 dark:text-orange-300'],
            'completed' => ['Hoàn thành', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'],
            'published' => ['Đã công bố', 'bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-300'],
            'archived' => ['Lưu trữ', 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'],
        ];

        [$statusLabel, $statusClass] = $statusMap[$exam->status] ?? [
            'Không rõ',
            'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
        ];

        $requiredAnswerCount = $exam->question_count * max($exam->exam_codes_count, 1);
        $answerPercent =
            $requiredAnswerCount > 0 ? min(100, round(($exam->answer_keys_count / $requiredAnswerCount) * 100)) : 0;
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard',
                'url' => route('teacher.dashboard'),
                'icon' => 'home',
            ],
            [
                'label' => 'Kỳ thi của tôi',
                'url' => route('teacher.exams.index'),
            ],
            [
                'label' => $exam->subject_name,
            ],
        ]" />

        {{-- Exam codes --}}
        <section class="app-card ui-reveal">
            <div class="app-card-header ui-reveal">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                        inventory_2
                    </span>
                    Mã đề & đáp án
                </h2>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Thêm mã đề trước, sau đó nhập đáp án đúng cho từng mã đề.
                </p>
            </div>

            <div class="app-card-body space-y-4 ui-reveal">
                {{-- Add exam code --}}
                <form method="POST" action="{{ route('teacher.exams.exam-codes.store', $exam) }}"
                    class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                    @csrf

                    <label for="code"
                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        Thêm mã đề
                    </label>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input id="code" name="code" type="text" value="{{ old('code') }}"
                            class="app-input uppercase @error('code') border-red-400 dark:border-red-600 @enderror"
                            placeholder="VD: 101, 102, 103" autocomplete="off">

                        <button type="submit" class="app-btn-primary shrink-0 ui-hover-lift">
                            <span class="material-symbols-outlined text-[15px]">add</span>
                            Thêm
                        </button>
                    </div>

                    @error('code')
                        <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </form>

                {{-- Answer progress --}}
                <div>
                    <div class="mb-1 flex items-center justify-between text-[11px] font-semibold">
                        <span class="text-slate-500 dark:text-slate-400">Tiến độ nhập đáp án</span>
                        <span class="text-blue-700 dark:text-blue-300">{{ $answerPercent }}%</span>
                    </div>

                    <div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-blue-700 dark:bg-blue-400" style="width: {{ $answerPercent }}%">
                        </div>
                    </div>

                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                        Đã nhập {{ $exam->answer_keys_count }}/{{ $requiredAnswerCount }} đáp án cần thiết.
                    </p>
                </div>

                {{-- List --}}
                <div class="overflow-hidden rounded-[2px] border border-slate-200 dark:border-slate-800">
                    <div
                        class="grid grid-cols-[1fr_90px_90px] bg-slate-50 px-3 py-2 text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                        <div>Mã đề</div>
                        <div class="text-center">Đáp án</div>
                        <div class="text-right">Thao tác</div>
                    </div>

                    <div class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($exam->examCodes as $examCode)
                            <div class="ui-row-reveal grid grid-cols-[1fr_90px_90px] items-center px-3 py-2"
                                style="transition-delay: {{ min($loop->index * 45, 360) }}ms;">
                                <div class="min-w-0">
                                    <div class="font-mono text-[12px] font-bold text-slate-900 dark:text-slate-100">
                                        {{ $examCode->code }}
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $examCode->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                </div>

                                <div class="text-center">
                                    <span
                                        class="inline-flex rounded-[2px] bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {{ $examCode->answer_keys_count }}/{{ $exam->question_count }}
                                    </span>
                                </div>

                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('teacher.exam-codes.answer-keys.edit', $examCode) }}"
                                        class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-500 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-blue-950 dark:hover:text-blue-300"
                                        title="Nhập đáp án">
                                        <span class="material-symbols-outlined text-[16px]">fact_check</span>
                                    </a>

                                    <form method="POST"
                                        action="{{ route('teacher.exams.exam-codes.destroy', [$exam, $examCode]) }}"
                                        class="js-delete-exam-code-form">
                                        @csrf
                                        @method('DELETE')

                                        <button type="button"
                                            class="ui-hover-lift js-delete-exam-code-btn inline-flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-500 hover:bg-red-50 hover:text-red-700 dark:text-slate-300 dark:hover:bg-red-950 dark:hover:text-red-300"
                                            data-code="{{ $examCode->code }}" title="Xóa mã đề">
                                            <span class="material-symbols-outlined text-[16px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="px-3 py-8 text-center">
                                <div
                                    class="mx-auto flex h-10 w-10 items-center justify-center rounded-[2px] bg-slate-100 text-slate-400 dark:bg-slate-800">
                                    <span class="material-symbols-outlined text-[22px]">inventory_2</span>
                                </div>

                                <div class="mt-2 text-[12px] font-bold text-slate-800 dark:text-slate-100">
                                    Chưa có mã đề
                                </div>

                                <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    Hãy thêm mã đề, ví dụ 101 hoặc 102, trước khi nhập đáp án.
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div
                    class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    <div class="mb-1 flex items-center gap-2 font-bold">
                        <span class="material-symbols-outlined text-[15px]">warning</span>
                        Lưu ý
                    </div>
                    <p>
                        Không thể xóa mã đề nếu mã đề đó đã có đáp án. Sau này khi đã có bài làm, hệ thống cũng sẽ khóa việc
                        xóa mã đề.
                    </p>
                </div>
            </div>
        </section>

        {{-- Tabs --}}
        <section class="overflow-x-auto border-b border-slate-200 dark:border-slate-800">
            <div class="flex min-w-max gap-4">
                <a href="#"
                    class="border-b-2 border-blue-700 px-1 pb-2 text-[11px] font-bold text-blue-700 dark:border-blue-300 dark:text-blue-300">
                    Tổng quan
                </a>

                <a href="#"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                    onclick="showToast('Đang phát triển', 'Chức năng danh sách sinh viên sẽ được thêm sau.', 'info'); return false;">
                    Danh sách SV
                </a>

                <a href="#"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                    onclick="showToast('Đang phát triển', 'Chức năng mã đề và đáp án sẽ được thêm ở bước tiếp theo.', 'info'); return false;">
                    Mã đề & Đáp án
                </a>

                <a href="#"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                    onclick="showToast('Đang phát triển', 'Chức năng upload và chấm bài sẽ được thêm sau.', 'info'); return false;">
                    Upload & Chấm bài
                </a>

                <a href="#"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                    onclick="showToast('Đang phát triển', 'Chức năng kết quả sẽ được thêm sau.', 'info'); return false;">
                    Kết quả
                </a>
            </div>
        </section>

        {{-- Summary cards --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="app-card ui-reveal">
                <div class="px-3 py-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Số câu hỏi
                            </p>
                            <p class="mt-1 text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $exam->question_count }}
                            </p>
                        </div>

                        <span class="material-symbols-outlined text-[22px] text-blue-700 dark:text-blue-300">
                            quiz
                        </span>
                    </div>
                </div>
            </div>

            <div class="app-card ui-reveal">
                <div class="px-3 py-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã đề
                            </p>
                            <p class="mt-1 text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $exam->exam_codes_count }}
                            </p>
                        </div>

                        <span class="material-symbols-outlined text-[22px] text-purple-700 dark:text-purple-300">
                            inventory_2
                        </span>
                    </div>
                </div>
            </div>

            <div class="app-card ui-reveal">
                <div class="px-3 py-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Đáp án đã nhập
                            </p>
                            <p class="mt-1 text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $exam->answer_keys_count }}
                            </p>
                        </div>

                        <span class="material-symbols-outlined text-[22px] text-emerald-700 dark:text-emerald-300">
                            fact_check
                        </span>
                    </div>
                </div>
            </div>

            <div class="app-card ui-reveal">
                <div class="px-3 py-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Trạng thái
                            </p>
                            <p class="mt-1 text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ $statusLabel }}
                            </p>
                        </div>

                        <span class="material-symbols-outlined text-[22px] text-amber-700 dark:text-amber-300">
                            flag
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main layout --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            {{-- Exam info --}}
            <section class="app-card ui-reveal">
                <div class="app-card-header ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                            info
                        </span>
                        Thông tin kỳ thi
                    </h2>
                </div>

                <div class="app-card-body ui-reveal">
                    <dl class="grid grid-cols-1 gap-2 md:grid-cols-2">
                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tên học phần
                            </dt>
                            <dd class="mt-1 truncate text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->subject_name }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã học phần
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->subject_code }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Nhóm/Lớp
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->class_group ?: '—' }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Số tín chỉ
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->credits }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Học kỳ
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->semester }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Năm học
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->school_year }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ngày thi
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->exam_date ? $exam->exam_date->format('d/m/Y') : '—' }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ca thi / Phòng
                            </dt>
                            <dd class="mt-1 truncate text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->exam_shift ?: '—' }} · {{ $exam->room ?: '—' }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Thang điểm
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ number_format($exam->score_scale, 0) }}
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Người phụ trách
                            </dt>
                            <dd class="mt-1 truncate text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ $exam->teacher->name ?? auth()->user()->name }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Setup status --}}
            <section class="app-card ui-reveal">
                <div class="app-card-header ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                            checklist
                        </span>
                        Trạng thái thiết lập
                    </h2>
                </div>

                <div class="app-card-body space-y-4 ui-reveal">
                    <div>
                        <div class="mb-1 flex items-center justify-between text-[11px] font-semibold">
                            <span class="text-slate-500 dark:text-slate-400">Tiến độ nhập đáp án</span>
                            <span class="text-blue-700 dark:text-blue-300">{{ $answerPercent }}%</span>
                        </div>

                        <div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div class="h-full rounded-full bg-blue-700 dark:bg-blue-400"
                                style="width: {{ $answerPercent }}%">
                            </div>
                        </div>

                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Đã nhập {{ $exam->answer_keys_count }}/{{ $requiredAnswerCount }} đáp án cần thiết.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div
                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950">
                            <div
                                class="mb-1 flex items-center gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                <span
                                    class="material-symbols-outlined text-[15px] {{ $exam->exam_codes_count > 0 ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                                    {{ $exam->exam_codes_count > 0 ? 'check_circle' : 'radio_button_unchecked' }}
                                </span>
                                Mã đề
                            </div>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                {{ $exam->exam_codes_count > 0 ? 'Đã có mã đề.' : 'Chưa có mã đề.' }}
                            </p>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950">
                            <div
                                class="mb-1 flex items-center gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                <span
                                    class="material-symbols-outlined text-[15px] {{ $answerPercent >= 100 ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                                    {{ $answerPercent >= 100 ? 'check_circle' : 'radio_button_unchecked' }}
                                </span>
                                Đáp án
                            </div>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                {{ $answerPercent >= 100 ? 'Đã nhập đủ đáp án.' : 'Cần nhập đủ đáp án cho từng mã đề.' }}
                            </p>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950">
                            <div
                                class="mb-1 flex items-center gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[15px] text-slate-400">
                                    radio_button_unchecked
                                </span>
                                Excel sinh viên
                            </div>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                Sẽ thêm ở module import Excel.
                            </p>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950">
                            <div
                                class="mb-1 flex items-center gap-2 text-[11px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[15px] text-slate-400">
                                    radio_button_unchecked
                                </span>
                                Bài làm
                            </div>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                Sẽ thêm ở module upload bài làm.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 border-t border-slate-200 pt-3 dark:border-slate-800 sm:flex-row">
                        <a href="#" class="app-btn-secondary flex-1 ui-hover-lift"
                            onclick="showToast('Đang phát triển', 'Chức năng thêm mã đề sẽ được làm ở bước tiếp theo.', 'info'); return false;">
                            <span class="material-symbols-outlined text-[15px]">inventory_2</span>
                            Thêm mã đề
                        </a>

                        <a href="#" class="app-btn-primary flex-1 ui-hover-lift"
                            onclick="showToast('Đang phát triển', 'Chức năng nhập đáp án sẽ được làm sau khi có mã đề.', 'info'); return false;">
                            <span class="material-symbols-outlined text-[15px]">fact_check</span>
                            Nhập đáp án
                        </a>
                    </div>
                </div>
            </section>
        </div>

        {{-- Note --}}
        <section class="app-card ui-reveal">
            <div class="app-card-body ui-reveal">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                        <span class="material-symbols-outlined text-[18px]">warning</span>
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            Việc cần làm trước khi chấm bài
                        </h2>
                        <p class="mt-1 text-[11px] leading-5 text-slate-600 dark:text-slate-300">
                            Kỳ thi cần có ít nhất một mã đề, đáp án đầy đủ theo số câu hỏi, danh sách sinh viên từ Excel
                            và ảnh bài làm trước khi hệ thống AI có thể chấm điểm.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.js-delete-exam-code-btn').forEach((button) => {
                button.addEventListener('click', () => {
                    const form = button.closest('form');
                    const code = button.dataset.code || 'mã đề này';

                    openConfirmModal({
                        title: 'Xác nhận xóa mã đề',
                        message: `Bạn có chắc chắn muốn xóa mã đề "${code}" không?`,
                        confirmText: 'Xóa',
                        cancelText: 'Hủy',
                        type: 'danger',
                        onConfirm: () => form.submit()
                    });
                });
            });
        });
    </script>
@endsection

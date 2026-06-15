@extends('layouts.app')

@section('page_title', 'Sửa kỳ thi')

@section('content')
    <div class="space-y-4">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('teacher.dashboard'), 'icon' => 'home'],
            ['label' => 'Kỳ thi của tôi', 'url' => route('teacher.exams.index')],
            ['label' => $exam->subject_name, 'url' => route('teacher.exams.show', $exam)],
            ['label' => 'Sửa kỳ thi'],
        ]" />

        <form method="POST" action="{{ route('teacher.exams.update', $exam) }}" class="app-card ui-reveal">
            @csrf
            @method('PUT')

            <input type="hidden" name="class_group" value="{{ old('class_group', $exam->class_group) }}">
            <input type="hidden" name="exam_date" value="{{ old('exam_date', optional($exam->exam_date)->format('Y-m-d')) }}">
            <input type="hidden" name="exam_shift" value="{{ old('exam_shift', $exam->exam_shift) }}">
            <input type="hidden" name="room" value="{{ old('room', $exam->room) }}">

            <div class="app-card-header">
                <h1 class="flex items-center gap-2 text-[16px] font-extrabold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-300">edit_document</span>
                    Thông tin kỳ thi / học phần
                </h1>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Chỉ chỉnh thông tin chung. Nhóm thi, ngày thi, ca thi, phòng thi và mã đề của từng nhóm được quản lý ở trang chi tiết kỳ thi.
                </p>
            </div>

            <div class="app-card-body space-y-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="subject_name" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Tên học phần *</label>
                        <input id="subject_name" name="subject_name" type="text" value="{{ old('subject_name', $exam->subject_name) }}"
                            class="app-input @error('subject_name') border-red-400 @enderror" autocomplete="off">
                        @error('subject_name')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject_code" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Mã học phần *</label>
                        <input id="subject_code" name="subject_code" type="text" value="{{ old('subject_code', $exam->subject_code) }}"
                            class="app-input uppercase @error('subject_code') border-red-400 @enderror" autocomplete="off">
                        @error('subject_code')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div>
                        <label for="credits" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Số tín chỉ *</label>
                        <input id="credits" name="credits" type="number" min="1" max="10"
                            value="{{ old('credits', $exam->credits) }}" class="app-input @error('credits') border-red-400 @enderror">
                        @error('credits')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="semester" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Học kỳ *</label>
                        <select id="semester" name="semester" class="app-select @error('semester') border-red-400 @enderror">
                            <option value="">Chọn học kỳ</option>
                            <option value="Học kỳ I" @selected(old('semester', $exam->semester) === 'Học kỳ I')>Học kỳ I</option>
                            <option value="Học kỳ II" @selected(old('semester', $exam->semester) === 'Học kỳ II')>Học kỳ II</option>
                            <option value="Học kỳ hè" @selected(old('semester', $exam->semester) === 'Học kỳ hè')>Học kỳ hè</option>
                        </select>
                        @error('semester')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="school_year" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Năm học *</label>
                        <input id="school_year" name="school_year" type="text" value="{{ old('school_year', $exam->school_year) }}"
                            class="app-input @error('school_year') border-red-400 @enderror" placeholder="2025 - 2026">
                        @error('school_year')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div>
                        <label for="question_count" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Số câu hỏi *</label>
                        <input id="question_count" name="question_count" type="number" min="1" max="100"
                            value="{{ old('question_count', $exam->question_count) }}"
                            class="app-input @error('question_count') border-red-400 @enderror">
                        @error('question_count')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="score_scale" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Thang điểm *</label>
                        <select id="score_scale" name="score_scale" class="app-select @error('score_scale') border-red-400 @enderror">
                            <option value="10" @selected(old('score_scale', $exam->score_scale) == 10)>Thang điểm 10</option>
                            <option value="100" @selected(old('score_scale', $exam->score_scale) == 100)>Thang điểm 100</option>
                        </select>
                        @error('score_scale')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Trạng thái</label>
                        <select id="status" name="status" class="app-select @error('status') border-red-400 @enderror">
                            <option value="draft" @selected(old('status', $exam->status) === 'draft')>Nháp</option>
                            <option value="ready" @selected(old('status', $exam->status) === 'ready')>Sẵn sàng</option>
                            <option value="grading" @selected(old('status', $exam->status) === 'grading')>Đang chấm</option>
                            <option value="reviewing" @selected(old('status', $exam->status) === 'reviewing')>Cần kiểm tra</option>
                            <option value="completed" @selected(old('status', $exam->status) === 'completed')>Hoàn thành</option>
                            <option value="published" @selected(old('status', $exam->status) === 'published')>Đã công bố</option>
                            <option value="archived" @selected(old('status', $exam->status) === 'archived')>Lưu trữ</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="process_percent" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">%KT</label>
                        <input id="process_percent" name="process_percent" type="number" min="0" max="100"
                            value="{{ old('process_percent', $exam->process_percent) }}"
                            class="app-input @error('process_percent') border-red-400 @enderror">
                        @error('process_percent')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="lecturer_name" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">CBGD</label>
                        <input id="lecturer_name" name="lecturer_name" type="text"
                            value="{{ old('lecturer_name', $exam->lecturer_name) }}"
                            class="app-input @error('lecturer_name') border-red-400 @enderror">
                        @error('lecturer_name')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                <a href="{{ route('teacher.exams.show', $exam) }}" class="app-btn-secondary">Hủy</a>
                <button type="submit" class="app-btn-primary">
                    <span class="material-symbols-outlined text-[15px]">save</span>
                    Lưu thay đổi
                </button>
            </div>
        </form>
    </div>
@endsection

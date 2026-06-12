@extends('layouts.app')

@section('page_title', 'Tạo kỳ thi mới')

@section('content')
    <div class="space-y-4">
        {{-- Breadcrumb --}}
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
                'label' => 'Tạo kỳ thi mới',
            ],
        ]" />

        {{-- Header --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between ui-reveal">
            <div>
                <h1 class="text-[18px] font-bold text-slate-900 dark:text-slate-100">
                    Tạo kỳ thi mới
                </h1>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Thiết lập thông tin học phần, ngày thi và cấu hình phiếu OMR.
                </p>
            </div>

            <a href="{{ route('teacher.exams.index') }}" class="app-btn-secondary ui-hover-lift">
                <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                Quay lại
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_320px]">
            {{-- Cột trái: Form thông tin kỳ thi --}}
            <form method="POST" action="{{ route('teacher.exams.store') }}" class="app-card ui-reveal">
                @csrf

                <div class="app-card-header ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span
                            class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">edit_document</span>
                        Thông tin kỳ thi
                    </h2>
                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                        Các trường có dấu * là bắt buộc.
                    </p>
                </div>

                <div class="app-card-body space-y-4 ui-reveal">
                    {{-- Course --}}
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label for="subject_name"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tên học phần *
                            </label>
                            <input id="subject_name" name="subject_name" type="text" value="{{ old('subject_name') }}"
                                class="app-input @error('subject_name') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: Lập trình nhúng" autocomplete="off">
                            @error('subject_name')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="subject_code"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã học phần *
                            </label>
                            <input id="subject_code" name="subject_code" type="text" value="{{ old('subject_code') }}"
                                class="app-input uppercase @error('subject_code') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: G07081" autocomplete="off">
                            @error('subject_code')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Class + credits --}}
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div class="md:col-span-2">
                            <label for="class_group"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Nhóm/Lớp
                            </label>
                            <input id="class_group" name="class_group" type="text" value="{{ old('class_group') }}"
                                class="app-input @error('class_group') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: 02 hoặc B022TT2" autocomplete="off">
                            @error('class_group')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="credits"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Số tín chỉ *
                            </label>
                            <input id="credits" name="credits" type="number" min="1" max="10"
                                value="{{ old('credits', 3) }}"
                                class="app-input @error('credits') border-red-400 dark:border-red-600 @enderror">
                            @error('credits')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Semester + year --}}
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label for="semester"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Học kỳ *
                            </label>
                            <select id="semester" name="semester"
                                class="app-select @error('semester') border-red-400 dark:border-red-600 @enderror">
                                <option value="">Chọn học kỳ</option>
                                <option value="Học kỳ I" @selected(old('semester') === 'Học kỳ I')>Học kỳ I</option>
                                <option value="Học kỳ II" @selected(old('semester') === 'Học kỳ II')>Học kỳ II</option>
                                <option value="Học kỳ hè" @selected(old('semester') === 'Học kỳ hè')>Học kỳ hè</option>
                            </select>
                            @error('semester')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school_year"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Năm học *
                            </label>
                            <input id="school_year" name="school_year" type="text"
                                value="{{ old('school_year', '2025 - 2026') }}"
                                class="app-input @error('school_year') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: 2025 - 2026">
                            @error('school_year')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Exam details --}}
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                        <div>
                            <label for="exam_date"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ngày thi *
                            </label>
                            <input id="exam_date" name="exam_date" type="date" value="{{ old('exam_date') }}"
                                class="app-input @error('exam_date') border-red-400 dark:border-red-600 @enderror">
                            @error('exam_date')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="exam_shift"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ca thi
                            </label>
                            <input id="exam_shift" name="exam_shift" type="text" value="{{ old('exam_shift') }}"
                                class="app-input @error('exam_shift') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: Ca 1">
                            @error('exam_shift')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="room"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Phòng thi
                            </label>
                            <input id="room" name="room" type="text" value="{{ old('room') }}"
                                class="app-input @error('room') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: A101">
                            @error('room')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="process_percent"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                %KT
                            </label>
                            <input id="process_percent" name="process_percent" type="number" min="0"
                                max="100" value="{{ old('process_percent') }}"
                                class="app-input @error('process_percent') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: 40">
                            @error('process_percent')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="lecturer_name"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                CBGD
                            </label>
                            <input id="lecturer_name" name="lecturer_name" type="text"
                                value="{{ old('lecturer_name') }}"
                                class="app-input @error('lecturer_name') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: Nguyễn Văn A">
                            @error('lecturer_name')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- OMR settings --}}
                    <div class="border-t border-slate-200 pt-4 dark:border-slate-800">
                        <div class="mb-3 flex items-center gap-2">
                            <span
                                class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">document_scanner</span>
                            <h3 class="text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                Cấu hình chấm OMR
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div>
                                <label for="question_count"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Số câu hỏi *
                                </label>
                                <input id="question_count" name="question_count" type="number" min="1"
                                    max="100" value="{{ old('question_count', 40) }}"
                                    class="app-input @error('question_count') border-red-400 dark:border-red-600 @enderror">
                                @error('question_count')
                                    <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div>
                                <label for="score_scale"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Thang điểm *
                                </label>
                                <select id="score_scale" name="score_scale"
                                    class="app-select @error('score_scale') border-red-400 dark:border-red-600 @enderror">
                                    <option value="10" @selected(old('score_scale', 10) == 10)>Thang điểm 10</option>
                                    <option value="100" @selected(old('score_scale') == 100)>Thang điểm 100</option>
                                </select>
                                @error('score_scale')
                                    <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div
                        class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 dark:border-slate-800 sm:flex-row sm:justify-end">
                        <a href="{{ route('teacher.exams.index') }}" class="app-btn-secondary ui-hover-lift">
                            Hủy
                        </a>

                        <button type="submit" class="app-btn-primary ui-hover-lift">
                            <span class="material-symbols-outlined text-[15px]">save</span>
                            Lưu kỳ thi
                        </button>
                    </div>
                </div>
            </form>

            {{-- Cột phải: Hướng dẫn --}}
            <aside class="space-y-4">
                <div class="app-card xl:sticky xl:top-16 ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span
                                class="material-symbols-outlined text-[17px] text-amber-600 dark:text-amber-300">lightbulb</span>
                            Hướng dẫn thiết lập
                        </h2>
                    </div>

                    <div
                        class="app-card-body space-y-3 text-[11px] leading-5 text-slate-600 dark:text-slate-300 ui-reveal">
                        <div class="flex gap-2">
                            <span
                                class="material-symbols-outlined mt-0.5 text-[15px] text-blue-700 dark:text-blue-300">check_circle</span>
                            <p>
                                <strong>Mã học phần</strong>, <strong>nhóm/lớp</strong> và <strong>ngày thi</strong> dùng để
                                quản lý lô bài làm.
                            </p>
                        </div>

                        <div class="flex gap-2">
                            <span
                                class="material-symbols-outlined mt-0.5 text-[15px] text-blue-700 dark:text-blue-300">check_circle</span>
                            <p>
                                <strong>Số câu hỏi</strong> quyết định phạm vi chấm điểm. Ví dụ nhập 40 thì chỉ chấm câu 1
                                đến 40.
                            </p>
                        </div>

                        <div
                            class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <div class="mb-1 flex items-center gap-2 font-bold">
                                <span class="material-symbols-outlined text-[15px]">warning</span>
                                Lưu ý OMR
                            </div>
                            <p>
                                Số câu hỏi phải khớp mẫu phiếu đang dùng. Nhập sai số câu sẽ làm sai thống kê điểm và cảnh
                                báo.
                            </p>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                            <div class="mb-1 font-bold text-slate-800 dark:text-slate-100">
                                Luồng sau khi tạo
                            </div>
                            <ol class="list-decimal space-y-1 pl-4">
                                <li>Thêm mã đề.</li>
                                <li>Nhập đáp án đúng.</li>
                                <li>Import Excel sinh viên.</li>
                                <li>Upload ảnh bài làm.</li>
                                <li>Chấm AI và kiểm tra cảnh báo.</li>
                                <li>Công bố điểm cho sinh viên.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

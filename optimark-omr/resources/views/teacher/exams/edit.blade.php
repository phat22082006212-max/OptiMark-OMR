@extends('layouts.app')

@section('page_title', 'Sửa kỳ thi')

@section('content')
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
                'url' => route('teacher.exams.show', $exam),
            ],
            [
                'label' => 'Chỉnh sửa',
            ],
        ]" />

        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between ui-reveal">
            <div>
                <h1 class="text-[18px] font-bold text-slate-900 dark:text-slate-100">
                    Sửa kỳ thi
                </h1>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Cập nhật thông tin học phần, ngày thi và cấu hình chấm OMR.
                </p>
            </div>

            <a href="{{ route('teacher.exams.show', $exam) }}" class="app-btn-secondary ui-hover-lift">
                <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                Quay lại chi tiết
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_320px]">
            <form method="POST" action="{{ route('teacher.exams.update', $exam) }}" class="app-card ui-reveal">
                @csrf
                @method('PUT')

                <div class="app-card-header ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                            edit_document
                        </span>
                        Thông tin kỳ thi
                    </h2>
                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                        Các trường có dấu * là bắt buộc.
                    </p>
                </div>

                <div class="app-card-body space-y-4 ui-reveal">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label for="subject_name"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tên học phần *
                            </label>
                            <input id="subject_name" name="subject_name" type="text"
                                value="{{ old('subject_name', $exam->subject_name) }}"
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
                            <input id="subject_code" name="subject_code" type="text"
                                value="{{ old('subject_code', $exam->subject_code) }}"
                                class="app-input uppercase @error('subject_code') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: G07081" autocomplete="off">
                            @error('subject_code')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div class="md:col-span-2">
                            <label for="class_group"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Nhóm/Lớp
                            </label>
                            <input id="class_group" name="class_group" type="text"
                                value="{{ old('class_group', $exam->class_group) }}"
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
                                value="{{ old('credits', $exam->credits) }}"
                                class="app-input @error('credits') border-red-400 dark:border-red-600 @enderror">
                            @error('credits')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label for="semester"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Học kỳ *
                            </label>
                            <select id="semester" name="semester"
                                class="app-select @error('semester') border-red-400 dark:border-red-600 @enderror">
                                <option value="">Chọn học kỳ</option>
                                <option value="Học kỳ I" @selected(old('semester', $exam->semester) === 'Học kỳ I')>Học kỳ I</option>
                                <option value="Học kỳ II" @selected(old('semester', $exam->semester) === 'Học kỳ II')>Học kỳ II</option>
                                <option value="Học kỳ hè" @selected(old('semester', $exam->semester) === 'Học kỳ hè')>Học kỳ hè</option>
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
                                value="{{ old('school_year', $exam->school_year) }}"
                                class="app-input @error('school_year') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: 2025 - 2026" autocomplete="off">
                            @error('school_year')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                        <div>
                            <label for="exam_date"
                                class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ngày thi *
                            </label>
                            <input id="exam_date" name="exam_date" type="date"
                                value="{{ old('exam_date', optional($exam->exam_date)->format('Y-m-d')) }}"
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
                            <input id="exam_shift" name="exam_shift" type="text"
                                value="{{ old('exam_shift', $exam->exam_shift) }}"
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
                            <input id="room" name="room" type="text" value="{{ old('room', $exam->room) }}"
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
                                max="100" value="{{ old('process_percent', $exam->process_percent) }}"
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
                                value="{{ old('lecturer_name', $exam->lecturer_name) }}"
                                class="app-input @error('lecturer_name') border-red-400 dark:border-red-600 @enderror"
                                placeholder="VD: Nguyễn Văn A">
                            @error('lecturer_name')
                                <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-4 dark:border-slate-800">
                        <div class="mb-3 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                document_scanner
                            </span>
                            <h3 class="text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                Cấu hình chấm OMR
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                            <div>
                                <label for="question_count"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Số câu hỏi *
                                </label>
                                <input id="question_count" name="question_count" type="number" min="1"
                                    max="100" value="{{ old('question_count', $exam->question_count) }}"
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
                                    <option value="10" @selected(old('score_scale', $exam->score_scale) == 10)>Thang điểm 10</option>
                                    <option value="100" @selected(old('score_scale', $exam->score_scale) == 100)>Thang điểm 100</option>
                                </select>
                                @error('score_scale')
                                    <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div>
                                <label for="status"
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Trạng thái
                                </label>
                                <select id="status" name="status"
                                    class="app-select @error('status') border-red-400 dark:border-red-600 @enderror">
                                    <option value="draft" @selected(old('status', $exam->status) === 'draft')>Nháp</option>
                                    <option value="ready" @selected(old('status', $exam->status) === 'ready')>Sẵn sàng</option>
                                    <option value="grading" @selected(old('status', $exam->status) === 'grading')>Đang chấm</option>
                                    <option value="reviewing" @selected(old('status', $exam->status) === 'reviewing')>Cần kiểm tra</option>
                                    <option value="completed" @selected(old('status', $exam->status) === 'completed')>Hoàn thành</option>
                                    <option value="published" @selected(old('status', $exam->status) === 'published')>Đã công bố</option>
                                    <option value="archived" @selected(old('status', $exam->status) === 'archived')>Lưu trữ</option>
                                </select>
                                @error('status')
                                    <p class="mt-1 text-[10px] font-medium text-red-600 dark:text-red-400">{{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 dark:border-slate-800 sm:flex-row sm:justify-end">
                        <a href="{{ route('teacher.exams.show', $exam) }}" class="app-btn-secondary ui-hover-lift">
                            Hủy
                        </a>

                        <button type="submit" class="app-btn-primary ui-hover-lift">
                            <span class="material-symbols-outlined text-[15px]">save</span>
                            Cập nhật kỳ thi
                        </button>
                    </div>
                </div>
            </form>

            <aside class="space-y-4">
                <div class="app-card xl:sticky xl:top-16 ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-amber-600 dark:text-amber-300">
                                warning
                            </span>
                            Lưu ý chỉnh sửa
                        </h2>
                    </div>

                    <div
                        class="app-card-body space-y-3 text-[11px] leading-5 text-slate-600 dark:text-slate-300 ui-reveal">
                        <p>
                            Không nên đổi <strong>số câu hỏi</strong> sau khi đã nhập đáp án hoặc đã chấm bài,
                            vì có thể làm lệch kết quả chấm.
                        </p>

                        <p>
                            Trạng thái kỳ thi dùng để kiểm soát luồng xử lý. Khi hệ thống đã có đầy đủ mã đề và đáp án,
                            bạn có thể chuyển sang trạng thái <strong>Sẵn sàng</strong>.
                        </p>

                        <div
                            class="rounded-[2px] border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <div class="mb-1 flex items-center gap-2 font-bold">
                                <span class="material-symbols-outlined text-[15px]">info</span>
                                Gợi ý
                            </div>
                            <p>
                                Các thông tin như mã đề, đáp án, danh sách sinh viên và bài làm sẽ được quản lý ở các tab
                                riêng trong chi tiết kỳ thi.
                            </p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

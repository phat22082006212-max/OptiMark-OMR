@extends('layouts.app')

@section('page_title', 'Tạo kỳ thi mới')

@section('content')
    <div class="space-y-4">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('teacher.dashboard'), 'icon' => 'home'],
            ['label' => 'Kỳ thi của tôi', 'url' => route('teacher.exams.index')],
            ['label' => 'Tạo kỳ thi'],
        ]" />

        <form method="POST" action="{{ route('teacher.exams.store') }}" class="app-card ui-reveal">
            @csrf

            <div class="app-card-header">
                <h1 class="flex items-center gap-2 text-[16px] font-extrabold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-300">edit_document</span>
                    Thông tin kỳ thi / học phần
                </h1>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Kỳ thi chỉ lưu thông tin chung. Nhóm thi, ngày thi, ca thi, phòng thi và mã đề của từng nhóm sẽ thêm ở
                    trang chi tiết sau khi tạo.
                </p>
            </div>

            <div class="app-card-body space-y-4">
                @php
                    $selectedSubjectCode = old('subject_code');
                @endphp

                <input id="subject_name" name="subject_name" type="hidden" value="{{ old('subject_name') }}">

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="subject_code" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">
                            Mã học phần *
                        </label>

                        <select id="subject_code" name="subject_code"
                            class="app-select js-subject-select @error('subject_code') border-red-400 @enderror">
                            <option value="">Chọn mã học phần</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->subject_code }}" data-name="{{ $subject->subject_name }}"
                                    data-credits="{{ $subject->credit_count }}" @selected($selectedSubjectCode === $subject->subject_code)>
                                    {{ $subject->subject_code }} - {{ $subject->subject_name }}
                                </option>
                            @endforeach
                        </select>

                        @error('subject_code')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject_name_select" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">
                            Tên học phần *
                        </label>

                        <select id="subject_name_select"
                            class="app-select js-subject-select @error('subject_name') border-red-400 @enderror">
                            <option value="">Chọn tên học phần</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->subject_code }}" data-name="{{ $subject->subject_name }}"
                                    data-credits="{{ $subject->credit_count }}" @selected($selectedSubjectCode === $subject->subject_code)>
                                    {{ $subject->subject_name }} ({{ $subject->subject_code }})
                                </option>
                            @endforeach
                        </select>

                        @error('subject_name')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div>
                        <label for="credits" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Số tín chỉ
                            *</label>
                        <input id="credits" name="credits" type="number" min="1" max="10"
                            value="{{ old('credits', 3) }}" class="app-input @error('credits') border-red-400 @enderror"
                            readonly>
                        @error('credits')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="semester" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Học kỳ
                            *</label>
                        <select id="semester" name="semester"
                            class="app-select @error('semester') border-red-400 @enderror">
                            <option value="">Chọn học kỳ</option>
                            <option value="Học kỳ I" @selected(old('semester') === 'Học kỳ I')>Học kỳ I</option>
                            <option value="Học kỳ II" @selected(old('semester') === 'Học kỳ II')>Học kỳ II</option>
                            <option value="Học kỳ hè" @selected(old('semester') === 'Học kỳ hè')>Học kỳ hè</option>
                        </select>
                        @error('semester')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="school_year" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Năm học
                            *</label>
                        <input id="school_year" name="school_year" type="text"
                            value="{{ old('school_year', '2025 - 2026') }}"
                            class="app-input @error('school_year') border-red-400 @enderror" placeholder="2025 - 2026">
                        @error('school_year')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="question_count" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Số câu
                            hỏi *</label>
                        <input id="question_count" name="question_count" type="number" min="1" max="100"
                            value="{{ old('question_count', 40) }}"
                            class="app-input @error('question_count') border-red-400 @enderror">
                        @error('question_count')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="score_scale" class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Thang
                            điểm *</label>
                        <select id="score_scale" name="score_scale"
                            class="app-select @error('score_scale') border-red-400 @enderror">
                            <option value="10" @selected(old('score_scale', 10) == 10)>Thang điểm 10</option>
                            <option value="100" @selected(old('score_scale') == 100)>Thang điểm 100</option>
                        </select>
                        @error('score_scale')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label for="process_percent"
                            class="mb-1 block text-[10px] font-bold uppercase text-slate-500">%KT</label>
                        <input id="process_percent" name="process_percent" type="number" min="0" max="100"
                            value="{{ old('process_percent') }}"
                            class="app-input @error('process_percent') border-red-400 @enderror">
                        @error('process_percent')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="lecturer_name"
                            class="mb-1 block text-[10px] font-bold uppercase text-slate-500">CBGD</label>
                        <input id="lecturer_name" name="lecturer_name" type="text" value="{{ old('lecturer_name') }}"
                            class="app-input @error('lecturer_name') border-red-400 @enderror">
                        @error('lecturer_name')
                            <p class="mt-1 text-[10px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                <a href="{{ route('teacher.exams.index') }}" class="app-btn-secondary">Hủy</a>
                <button type="submit" class="app-btn-primary">
                    <span class="material-symbols-outlined text-[15px]">save</span>
                    Tạo kỳ thi
                </button>
            </div>
        </form>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const codeSelect = document.getElementById('subject_code');
            const nameSelect = document.getElementById('subject_name_select');
            const nameHidden = document.getElementById('subject_name');
            const creditsInput = document.getElementById('credits');

            let codeTom = null;
            let nameTom = null;
            let syncing = false;

            function getSelectedOption(select) {
                return select.options[select.selectedIndex] || null;
            }

            function setSelectValue(select, tom, value) {
                if (tom) {
                    tom.setValue(value || '', true);
                } else {
                    select.value = value || '';
                }
            }

            function applySubjectFrom(select, targetSelect, targetTom) {
                if (syncing) {
                    return;
                }

                syncing = true;

                const option = getSelectedOption(select);
                const code = option?.value || '';
                const name = option?.dataset.name || '';
                const credits = option?.dataset.credits || '';

                setSelectValue(targetSelect, targetTom, code);
                nameHidden.value = name;

                if (credits !== '') {
                    creditsInput.value = credits;
                }

                syncing = false;
            }

            if (window.TomSelect) {
                codeTom = new TomSelect(codeSelect, {
                    create: false,
                    maxOptions: 5000,
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    }
                });

                nameTom = new TomSelect(nameSelect, {
                    create: false,
                    maxOptions: 5000,
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    }
                });

                codeTom.on('change', function() {
                    applySubjectFrom(codeSelect, nameSelect, nameTom);
                });

                nameTom.on('change', function() {
                    applySubjectFrom(nameSelect, codeSelect, codeTom);
                });
            } else {
                codeSelect.addEventListener('change', function() {
                    applySubjectFrom(codeSelect, nameSelect, nameTom);
                });

                nameSelect.addEventListener('change', function() {
                    applySubjectFrom(nameSelect, codeSelect, codeTom);
                });
            }

            if (codeSelect.value) {
                applySubjectFrom(codeSelect, nameSelect, nameTom);
            } else if (nameSelect.value) {
                applySubjectFrom(nameSelect, codeSelect, codeTom);
            }
        });
    </script>
@endsection

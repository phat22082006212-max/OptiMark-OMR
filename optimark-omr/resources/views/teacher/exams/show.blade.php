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

        $semester = $exam->semester ?: 'Chưa nhập';
        $academicYear = $exam->academic_year ?: $exam->school_year;
        $creditCount = $exam->credit_count ?: $exam->credits;
        $submissionCount = $exam->submissions_count ?? 0;
        $batchCount = $exam->submission_batches_count ?? 0;
        $canUpdateExam = auth()->user()?->hasPermission('exam.update') ?? false;
        $canDeleteExam = auth()->user()?->hasPermission('exam.delete') ?? false;
        $canManageAnswerKey = auth()->user()?->hasPermission('answer_key.manage') ?? false;
        $canUploadSubmission = auth()->user()?->hasPermission('submission.upload') ?? false;
        $canViewResult = auth()->user()?->hasPermission('result.view') ?? false;
        $canPublishResult = auth()->user()?->hasPermission('result.publish') ?? false;
        $canExportResult = auth()->user()?->hasPermission('result.export') ?? false;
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

        {{-- Header --}}
        <section class="app-card ui-reveal">
            <div class="px-4 py-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[14px]">assignment</span>
                                Kỳ thi
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] px-2 py-1 text-[10px] font-bold {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[10px] font-bold text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ $exam->subject_code }}
                            </span>
                        </div>

                        <h1 class="truncate text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ $exam->subject_name }}
                        </h1>

                        <p class="mt-1 text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Quản lý mã đề, đáp án, thông tin phiếu ghi điểm và trạng thái thiết lập kỳ thi.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($canUpdateExam)
                            <a href="{{ route('teacher.exams.edit', $exam) }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                                <span class="material-symbols-outlined text-[15px]">edit</span>
                                Sửa kỳ thi
                            </a>
                        @endif

                        @if ($canViewResult)
                        <a href="{{ route('teacher.results.index', ['exam_id' => $exam->id]) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-emerald-300 bg-white px-3 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                            <span class="material-symbols-outlined text-[15px]">leaderboard</span>
                            Kết quả
                        </a>
                        @endif

                        <a href="{{ route('teacher.exams.index') }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                            Quay lại
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Exam codes --}}
        <section id="exam-codes-section" class="app-card ui-reveal">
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
                @if ($canUpdateExam)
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
                @endif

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
                                    @if ($canManageAnswerKey)
                                        <a href="{{ route('teacher.exam-codes.answer-keys.edit', $examCode) }}"
                                            class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-500 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-blue-950 dark:hover:text-blue-300"
                                            title="Nhập đáp án">
                                            <span class="material-symbols-outlined text-[16px]">fact_check</span>
                                        </a>
                                    @endif

                                    @if ($canDeleteExam)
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
                                    @endif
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

        {{-- Exam groups --}}
        <section id="exam-groups-section" class="app-card ui-reveal">
            <div class="app-card-header ui-reveal">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                        groups
                    </span>
                    Nhóm thi
                </h2>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Một kỳ thi có thể có nhiều nhóm thi. Mỗi nhóm thi gắn đúng một mã đề; một mã đề có thể dùng cho nhiều
                    nhóm.
                </p>
            </div>

            <div class="app-card-body space-y-4 ui-reveal">
                @if ($canUpdateExam)
                    <form method="POST" action="{{ route('teacher.exams.groups.store', $exam) }}"
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        @csrf

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                            <div>
                                <label
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Tên nhóm thi
                                </label>
                                <input name="group_name" value="{{ old('group_name') }}" class="app-input" required
                                    maxlength="150" @disabled(!$canUpdateExam)
                                    placeholder="VD: Nhóm 01, Ca 1 - Phòng A101">
                            </div>

                            <div>
                                <label
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Mã đề
                                </label>
                                <select name="exam_code_id" class="app-select">
                                    <option value="">-- Chọn mã đề --</option>
                                    @foreach ($exam->examCodes as $examCode)
                                        <option value="{{ $examCode->id }}" @selected((string) old('exam_code_id') === (string) $examCode->id)>
                                            {{ $examCode->code }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Ngày thi
                                </label>
                                <input name="exam_date" type="date" value="{{ old('exam_date') }}"
                                    class="app-input">
                            </div>

                            <div>
                                <label
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Ca thi
                                </label>
                                <input name="exam_shift" value="{{ old('exam_shift') }}" class="app-input"
                                    maxlength="50" placeholder="VD: Ca 1">
                            </div>

                            <div>
                                <label
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    Phòng
                                </label>
                                <input name="exam_room" value="{{ old('exam_room') }}" class="app-input"
                                    maxlength="100" placeholder="VD: A101">
                            </div>

                        </div>

                        <div class="mt-3 flex justify-end">
                            <button type="submit" class="app-btn-primary ui-hover-lift">
                                <span class="material-symbols-outlined text-[15px]">add</span>
                                Thêm nhóm thi
                            </button>
                        </div>
                    </form>
                @endif

                <div class="overflow-hidden rounded-[2px] border border-slate-200 dark:border-slate-800">
                    <div
                        class="grid grid-cols-[1.2fr_1fr_90px_70px_90px_110px_150px_70px_70px] gap-2 bg-slate-50 px-3 py-2 text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                        <div>Nhóm thi</div>
                        <div>Ngày/Ca/Phòng</div>
                        <div>Mã đề</div>
                        <div class="text-center">Bài chấm</div>
                        <div>Trạng thái</div>
                        <div>Công bố</div>
                        <div class="text-right">Thao tác điểm</div>
                        <div class="text-right">Sửa</div>
                        <div class="text-right">Xóa</div>
                    </div>

                    <div class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($exam->examGroups as $group)
                            <div class="px-3 py-3">
                                <form method="POST" action="{{ route('teacher.exams.groups.update', [$exam, $group]) }}"
                                    class="grid grid-cols-[1.2fr_1fr_90px_70px_90px_110px_150px_70px_70px] items-start gap-2">
                                    @csrf
                                    @method('PATCH')

                                    <div class="space-y-1">
                                        <input name="group_name" value="{{ old('group_name', $group->group_name) }}"
                                            class="app-input" required maxlength="150" @disabled(!$canUpdateExam)>
                                    </div>

                                    <div class="space-y-1">
                                        <input name="exam_date" type="date"
                                            value="{{ old('exam_date', optional($group->exam_date)->format('Y-m-d')) }}"
                                            class="app-input" @disabled(!$canUpdateExam)>
                                        <input name="exam_shift" value="{{ old('exam_shift', $group->exam_shift) }}"
                                            class="app-input" maxlength="50" placeholder="Ca thi"
                                            @disabled(!$canUpdateExam)>
                                        <input name="exam_room" value="{{ old('exam_room', $group->exam_room) }}"
                                            class="app-input" maxlength="100" placeholder="Phòng"
                                            @disabled(!$canUpdateExam)>
                                    </div>

                                    <div>
                                        <select name="exam_code_id" class="app-select" @disabled($group->submissions_count > 0 || !$canUpdateExam)>
                                            <option value="">--</option>
                                            @foreach ($exam->examCodes as $examCode)
                                                <option value="{{ $examCode->id }}" @selected((string) old('exam_code_id', $group->exam_code_id) === (string) $examCode->id)>
                                                    {{ $examCode->code }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if (!$canDeleteExam)
                                        @elseif ($group->submissions_count > 0)
                                            <input type="hidden" name="exam_code_id"
                                                value="{{ $group->exam_code_id }}">
                                        @endif
                                    </div>

                                    <div class="pt-2 text-center text-[12px] font-bold text-slate-700 dark:text-slate-200">
                                        {{ $group->submissions_count }}
                                    </div>

                                    <div>
                                        <select name="status" class="app-select" @disabled(!$canUpdateExam)>
                                            <option value="active" @selected($group->status === 'active')>active</option>
                                            <option value="inactive" @selected($group->status === 'inactive')>inactive</option>
                                        </select>
                                    </div>

                                    <div class="space-y-1 pt-1">
                                        @if ($canPublishResult && $group->results_published_at)
                                            <span
                                                class="inline-flex rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                Đã công bố
                                            </span>
                                            <div class="text-[8px] leading-3 text-slate-500 dark:text-slate-400">
                                                {{ $group->results_published_at->format('d/m/Y H:i') }}
                                            </div>
                                            @if ($group->result_notification_sent_at)
                                                <div class="text-[8px] leading-3 text-blue-700 dark:text-blue-300">
                                                    Mail: {{ number_format($group->result_notification_count) }}
                                                </div>
                                            @endif
                                        @else
                                            <span
                                                class="inline-flex rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 text-[9px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                                Chưa công bố
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex flex-col items-end gap-1">
                                        @if ($canPublishResult && $group->results_published_at)
                                            <button type="submit" form="send-result-notifications-{{ $group->id }}"
                                                class="js-confirm-action inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-blue-200 bg-white px-2 text-[9px] font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300"
                                                data-confirm-title="Gửi lại thông báo?"
                                                data-confirm-message="Hệ thống sẽ gửi email thông báo công bố điểm cho sinh viên có tài khoản trong nhóm {{ $group->group_name }}. Email không chứa điểm.">
                                                <span class="material-symbols-outlined text-[13px]">mail</span>
                                                Gửi mail
                                            </button>
                                            <button type="submit" form="unpublish-results-{{ $group->id }}"
                                                class="js-confirm-action inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-red-200 bg-white px-2 text-[9px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                                data-confirm-title="Hủy công bố điểm?"
                                                data-confirm-message="Sinh viên sẽ không còn xem được điểm của nhóm {{ $group->group_name }} cho đến khi công bố lại.">
                                                <span class="material-symbols-outlined text-[13px]">visibility_off</span>
                                                Hủy
                                            </button>
                                        @elseif ($canPublishResult)
                                            <button type="submit" form="publish-results-{{ $group->id }}"
                                                class="js-confirm-action inline-flex h-7 items-center justify-center gap-1 rounded-[2px] border border-emerald-200 bg-white px-2 text-[9px] font-semibold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300"
                                                data-confirm-title="Công bố điểm?"
                                                data-confirm-message="Hệ thống sẽ công bố điểm nhóm {{ $group->group_name }} và gửi email thông báo cho sinh viên có tài khoản. Email không chứa điểm.">
                                                <span class="material-symbols-outlined text-[13px]">campaign</span>
                                                Công bố
                                            </button>
                                        @endif
                                    </div>

                                    <div class="text-right">
                                        @if ($canUpdateExam)
                                            <button type="submit"
                                                class="inline-flex h-8 items-center justify-center rounded-[2px] bg-blue-700 px-2 text-[10px] font-semibold text-white hover:bg-blue-800">
                                                Lưu
                                            </button>
                                        @endif
                                    </div>

                                    <div class="text-right">
                                        @if (!$canDeleteExam)
                                        @elseif ($group->submissions_count > 0)
                                            <span
                                                class="inline-flex h-8 items-center rounded-[2px] bg-slate-100 px-2 text-[10px] font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                Đã có bài
                                            </span>
                                        @else
                                            <button type="submit" form="delete-exam-group-{{ $group->id }}"
                                                class="inline-flex h-8 items-center justify-center rounded-[2px] border border-red-200 bg-white px-2 text-[10px] font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                                                Xóa
                                            </button>
                                        @endif
                                    </div>
                                </form>

                                @if ($canDeleteExam && $group->submissions_count === 0)
                                    <form id="delete-exam-group-{{ $group->id }}" method="POST"
                                        action="{{ route('teacher.exams.groups.destroy', [$exam, $group]) }}">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @endif

                                @if ($canPublishResult)
                                    <form id="publish-results-{{ $group->id }}" method="POST"
                                        action="{{ route('teacher.exam-groups.publish-results', $group) }}">
                                        @csrf
                                    </form>

                                    <form id="unpublish-results-{{ $group->id }}" method="POST"
                                        action="{{ route('teacher.exam-groups.unpublish-results', $group) }}">
                                        @csrf
                                    </form>

                                    <form id="send-result-notifications-{{ $group->id }}" method="POST"
                                        action="{{ route('teacher.exam-groups.send-result-notifications', $group) }}">
                                        @csrf
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="px-3 py-8 text-center">
                                <div
                                    class="mx-auto flex h-10 w-10 items-center justify-center rounded-[2px] bg-slate-100 text-slate-400 dark:bg-slate-800">
                                    <span class="material-symbols-outlined text-[22px]">groups</span>
                                </div>
                                <div class="mt-2 text-[12px] font-bold text-slate-800 dark:text-slate-100">
                                    Chưa có nhóm thi
                                </div>
                                <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    Thêm nhóm thi sau khi đã có mã đề, sau đó chọn nhóm khi chấm bài.
                                </div>
                            </div>
                        @endforelse
                    </div>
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

                <a href="#exam-codes-section"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                    Mã đề & Đáp án
                </a>

                <a href="#exam-groups-section"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                    Nhóm thi
                </a>

                @if ($canViewResult)
                <a href="{{ route('teacher.results.index', ['exam_id' => $exam->id]) }}"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                    Kết quả ghép
                </a>
                @endif

                @if ($canUploadSubmission)
                    <a href="{{ route('teacher.grading.index', ['exam_id' => $exam->id]) }}"
                        class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                        Upload & Chấm bài
                    </a>
                @endif

                @if ($canViewResult)
                <a href="{{ route('teacher.results.index', ['exam_id' => $exam->id]) }}"
                    class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                    Kết quả
                </a>
                @endif

                @if ($canExportResult)
                    <a href="#export-score-sheet-section"
                        class="px-1 pb-2 text-[11px] font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                        Xuất phiếu
                    </a>
                @endif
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

        {{-- Score sheet info --}}
        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">
                                description
                            </span>
                            Thông tin phiếu ghi điểm
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                            Dữ liệu này được dùng khi xuất phiếu ghi điểm Excel/PDF.
                        </p>
                    </div>

                    @if ($canUpdateExam)
                        <a href="{{ route('teacher.exams.edit', $exam) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            <span class="material-symbols-outlined text-[15px]">edit</span>
                            Sửa thông tin
                        </a>
                    @endif
                </div>
            </div>

            <div class="app-card-body">
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Học kỳ
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ $semester }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Năm học
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ $academicYear ?: 'Chưa nhập' }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Số tín chỉ
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ $creditCount ?: 'Chưa nhập' }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Nhóm thi
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($exam->exam_groups_count ?? $exam->examGroups->count()) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Bài chấm
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($submissionCount) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Đợt chấm
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($batchCount) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Mã đề
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($exam->exam_codes_count) }}
                        </div>
                    </div>

                    <div
                        class="rounded-[2px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            %KT
                        </div>
                        <div class="mt-1 text-[13px] font-bold text-slate-900 dark:text-slate-100">
                            {{ $exam->process_percent !== null ? $exam->process_percent . '%' : 'Chưa nhập' }}
                        </div>
                    </div>
                </div>

                <div
                    class="mt-3 rounded-[2px] border border-blue-200 bg-blue-50 p-3 dark:border-blue-900 dark:bg-blue-950/40">
                    <div class="text-[10px] font-bold uppercase text-blue-700 dark:text-blue-300">
                        Cán bộ giảng dạy
                    </div>
                    <div class="mt-1 text-[13px] font-bold text-blue-800 dark:text-blue-200">
                        {{ $exam->lecturer_name ?: 'Chưa nhập' }}
                    </div>
                </div>
            </div>
        </section>

        {{-- Export score sheet --}}
        @if ($canExportResult)
            <section id="export-score-sheet-section" class="app-card ui-reveal">
                <div class="app-card-header">
                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-emerald-700 dark:text-emerald-300">
                                    download
                                </span>
                                Xuất phiếu ghi điểm
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Chọn mã đề để xuất phiếu ghi điểm Excel/PDF. Hệ thống dùng bài đã chấm, ghép MSSV với Kho
                                sinh
                                viên và lấy STT/Số tờ từ bài thi AI đọc được.
                            </p>
                        </div>

                        @if ($canViewResult)
                        <a href="{{ route('teacher.results.index', ['exam_id' => $exam->id]) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            <span class="material-symbols-outlined text-[15px]">leaderboard</span>
                            Xem bảng kết quả
                        </a>
                        @endif
                    </div>
                </div>

                <div class="app-card-body">
                    @if ($exam->examCodes->count() > 0)
                        <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                            @foreach ($exam->examCodes as $examCode)
                                @php
                                    $answerCount = $examCode->answer_keys_count ?? 0;
                                    $submissionByCodeCount = $examCode->submissions_count ?? 0;
                                    $hasSubmissions = $submissionByCodeCount > 0;
                                @endphp

                                <div
                                    class="flex h-full flex-col rounded-[2px] border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                    <div class="border-b border-slate-100 p-3 dark:border-slate-800">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[2px] bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                        <span
                                                            class="material-symbols-outlined text-[16px]">description</span>
                                                    </span>

                                                    <div class="min-w-0">
                                                        <div
                                                            class="font-mono text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                                            Mã đề {{ $examCode->code }}
                                                        </div>
                                                        <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                                            Dữ liệu xuất từ bài đã chấm và tự ghép với Kho sinh viên theo
                                                            MSSV.
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <a href="{{ route('teacher.results.index', ['exam_id' => $exam->id, 'exam_code_id' => $examCode->id]) }}"
                                                class="inline-flex h-7 shrink-0 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[10px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                                <span class="material-symbols-outlined text-[13px]">visibility</span>
                                                Xem
                                            </a>
                                        </div>

                                        <div class="mt-3 grid grid-cols-3 gap-2">
                                            <div
                                                class="rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-2 text-center dark:border-blue-900 dark:bg-blue-950/40">
                                                <div
                                                    class="text-[9px] font-bold uppercase text-blue-700 dark:text-blue-300">
                                                    Đáp án
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[12px] font-extrabold text-blue-800 dark:text-blue-200">
                                                    {{ $answerCount }}/{{ $exam->question_count }}
                                                </div>
                                            </div>

                                            <div
                                                class="rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-2 text-center dark:border-emerald-900 dark:bg-emerald-950/40">
                                                <div
                                                    class="text-[9px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                                                    Ghép kho SV
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[12px] font-extrabold text-emerald-800 dark:text-emerald-200">
                                                    Theo MSSV
                                                </div>
                                            </div>

                                            <div
                                                class="rounded-[2px] border border-violet-200 bg-violet-50 px-2 py-2 text-center dark:border-violet-900 dark:bg-violet-950/40">
                                                <div
                                                    class="text-[9px] font-bold uppercase text-violet-700 dark:text-violet-300">
                                                    Bài chấm
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[12px] font-extrabold text-violet-800 dark:text-violet-200">
                                                    {{ number_format($submissionByCodeCount) }}
                                                </div>
                                            </div>
                                        </div>

                                        @if (!$hasSubmissions)
                                            <div
                                                class="mt-3 flex items-start gap-2 rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-2 text-[10px] font-semibold leading-4 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                                <span class="material-symbols-outlined mt-0.5 text-[14px]">warning</span>
                                                <span>Mã đề này chưa có bài chấm. Hãy chấm bài trước khi xuất phiếu.</span>
                                            </div>
                                        @endif
                                    </div>

                                    <form method="GET" action="{{ route('teacher.results.export') }}"
                                        class="mt-auto flex flex-col gap-2 bg-slate-50 p-3 dark:bg-slate-950">
                                        <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                                        <input type="hidden" name="exam_code_id" value="{{ $examCode->id }}">

                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="flex flex-wrap gap-2">
                                                @if ($hasSubmissions)
                                                    <button type="submit" name="format" value="score_sheet"
                                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-emerald-700 px-3 text-[10px] font-semibold text-white transition hover:bg-emerald-800">
                                                        <span class="material-symbols-outlined text-[13px]">download</span>
                                                        Excel phiếu
                                                    </button>

                                                    <button type="submit" name="format" value="score_sheet_pdf"
                                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-red-700 px-3 text-[10px] font-semibold text-white transition hover:bg-red-800">
                                                        <span
                                                            class="material-symbols-outlined text-[13px]">picture_as_pdf</span>
                                                        PDF
                                                    </button>
                                                @else
                                                    <button type="button"
                                                        onclick="showToast('Chưa có bài chấm', 'Hãy chấm bài cho mã đề {{ $examCode->code }} trước khi xuất phiếu.', 'warning');"
                                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-emerald-700 px-3 text-[10px] font-semibold text-white opacity-60">
                                                        <span class="material-symbols-outlined text-[13px]">download</span>
                                                        Excel phiếu
                                                    </button>

                                                    <button type="button"
                                                        onclick="showToast('Chưa có bài chấm', 'Hãy chấm bài cho mã đề {{ $examCode->code }} trước khi xuất PDF.', 'warning');"
                                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] bg-red-700 px-3 text-[10px] font-semibold text-white opacity-60">
                                                        <span
                                                            class="material-symbols-outlined text-[13px]">picture_as_pdf</span>
                                                        PDF
                                                    </button>
                                                @endif

                                                <button type="submit" name="format" value="table"
                                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-emerald-300 bg-white px-3 text-[10px] font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                                    <span class="material-symbols-outlined text-[13px]">table</span>
                                                    Bảng
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-[2px] border border-amber-200 bg-amber-50 p-4 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined mt-0.5 text-[16px]">info</span>
                                <div>
                                    <div class="font-bold">Chưa có mã đề để xuất phiếu ghi điểm</div>
                                    <div>
                                        Vui lòng thêm mã đề, nhập đáp án và chấm bài trước khi xuất phiếu ghi điểm.
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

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
                                Nhóm thi
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ number_format($exam->exam_groups_count ?? $exam->examGroups->count()) }} nhóm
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
                                Bài chấm
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ number_format($submissionCount) }} bài
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Ngày/Ca/Phòng
                            </dt>
                            <dd class="mt-1 truncate text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                Quản lý theo từng nhóm thi
                            </dd>
                        </div>

                        <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Thang điểm
                            </dt>
                            <dd class="mt-1 text-[12px] font-semibold text-slate-900 dark:text-slate-100">
                                {{ number_format((float) $exam->score_scale, 0) }}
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
                                <span
                                    class="material-symbols-outlined text-[15px] {{ $submissionCount > 0 ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                                    {{ $submissionCount > 0 ? 'check_circle' : 'radio_button_unchecked' }}
                                </span>
                                Bài làm
                            </div>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                @if ($submissionCount > 0)
                                    Đã có {{ number_format($submissionCount) }} bài chấm trong
                                    {{ number_format($batchCount) }} đợt.
                                @else
                                    Chưa có bài làm đã chấm.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-3 dark:border-slate-800">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            @if ($canUpdateExam)
                            <a href="#exam-codes-section"
                                class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <span class="material-symbols-outlined text-[15px]">inventory_2</span>
                                Thêm mã đề
                            </a>
                            @endif

                            @if ($canManageAnswerKey)
                            @if ($exam->examCodes->count() > 0)
                                <a href="{{ route('teacher.exam-codes.answer-keys.edit', $exam->examCodes->first()) }}"
                                    class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                                    <span class="material-symbols-outlined text-[15px]">fact_check</span>
                                    Nhập đáp án
                                </a>
                            @else
                                <button type="button"
                                    class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] bg-blue-700 px-3 text-[11px] font-semibold text-white opacity-60"
                                    onclick="showToast('Chưa có mã đề', 'Hãy thêm mã đề trước khi nhập đáp án.', 'warning');">
                                    <span class="material-symbols-outlined text-[15px]">fact_check</span>
                                    Nhập đáp án
                                </button>
                            @endif

                            @endif
                            @if ($canUploadSubmission)
                                <a href="{{ route('teacher.grading.index', ['exam_id' => $exam->id]) }}"
                                    class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] bg-emerald-700 px-3 text-[11px] font-semibold text-white transition hover:bg-emerald-800">
                                    <span class="material-symbols-outlined text-[15px]">document_scanner</span>
                                    Chấm bài
                                </a>
                            @endif

                            @if ($canViewResult)
                            <a href="{{ route('teacher.results.index', ['exam_id' => $exam->id]) }}"
                                class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] border border-blue-300 bg-white px-3 text-[11px] font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-300">
                                <span class="material-symbols-outlined text-[15px]">leaderboard</span>
                                Xem kết quả
                            </a>
                            @endif

                            @if ($canExportResult)
                                <a href="#export-score-sheet-section"
                                    class="inline-flex h-9 items-center justify-center gap-1 rounded-[2px] border border-red-300 bg-white px-3 text-[11px] font-semibold text-red-700 transition hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                                    <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                                    Xuất phiếu
                                </a>
                            @endif
                        </div>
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
                            Kỳ thi cần có ít nhất một mã đề, đáp án đầy đủ theo số câu hỏi và ảnh bài làm trước khi hệ thống
                            có thể chấm điểm. Thông tin sinh viên sẽ được ghép tự động từ Kho sinh viên do Admin quản lý.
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

            document.querySelectorAll('.js-confirm-action').forEach((button) => {
                button.addEventListener('click', (event) => {
                    event.preventDefault();

                    const formId = button.getAttribute('form');
                    const form = formId ? document.getElementById(formId) : button.closest('form');

                    if (!form) {
                        return;
                    }

                    const title = button.dataset.confirmTitle || 'Xác nhận thao tác';
                    const message = button.dataset.confirmMessage ||
                        'Bạn có chắc muốn thực hiện thao tác này?';
                    const submitForm = () => form.submit();

                    if (typeof openConfirmModal !== 'function') {
                        submitForm();
                        return;
                    }

                    try {
                        openConfirmModal({
                            title,
                            message,
                            confirmText: 'Xác nhận',
                            cancelText: 'Hủy',
                            type: 'warning',
                            onConfirm: submitForm
                        });
                    } catch (error) {
                        openConfirmModal(title, message, submitForm);
                    }
                });
            });
        });
    </script>
@endsection

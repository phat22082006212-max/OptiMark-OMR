@extends('layouts.app')

@section('page_title', 'Kỳ thi của tôi')

@section('content')
    @php
        $canCreateExam = auth()->user()?->hasPermission('exam.create') ?? false;
        $canUpdateExam = auth()->user()?->hasPermission('exam.update') ?? false;
        $canDeleteExam = auth()->user()?->hasPermission('exam.delete') ?? false;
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
            ],
        ]" />
        
        {{-- Page header --}}
        <div class="ui-reveal flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-[18px] font-bold text-slate-900 dark:text-slate-100">
                    Kỳ thi của tôi
                </h1>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Quản lý học phần, mã đề, đáp án và tiến độ chấm điểm.
                </p>
            </div>

            @if ($canCreateExam)
            <a href="{{ route('teacher.exams.create') }}" class="app-btn-primary ui-hover-lift">
                <span class="material-symbols-outlined text-[15px]">add</span>
                Tạo kỳ thi mới
            </a>
            @endif
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('teacher.exams.index') }}" class="app-card ui-reveal">
            <div class="app-card-body">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_auto] md:items-end">
                    <div>
                        <label
                            class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tìm kiếm
                        </label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[16px] text-slate-400">
                                search
                            </span>
                            <input type="text" name="keyword" value="{{ request('keyword') }}" class="app-input pl-8"
                                placeholder="Tên học phần, mã học phần, nhóm/lớp...">
                        </div>
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Trạng thái
                        </label>
                        <select name="status" class="app-select">
                            <option value="">Tất cả</option>
                            <option value="draft" @selected(request('status') === 'draft')>Nháp</option>
                            <option value="ready" @selected(request('status') === 'ready')>Sẵn sàng</option>
                            <option value="grading" @selected(request('status') === 'grading')>Đang chấm</option>
                            <option value="reviewing" @selected(request('status') === 'reviewing')>Cần kiểm tra</option>
                            <option value="completed" @selected(request('status') === 'completed')>Hoàn thành</option>
                            <option value="published" @selected(request('status') === 'published')>Đã công bố</option>
                            <option value="archived" @selected(request('status') === 'archived')>Lưu trữ</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="app-btn-secondary">
                            <span class="material-symbols-outlined text-[15px]">filter_alt</span>
                            Lọc
                        </button>

                        <a href="{{ route('teacher.exams.index') }}" class="app-btn-secondary">
                            <span class="material-symbols-outlined text-[15px]">refresh</span>
                            Reset
                        </a>
                    </div>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="app-card overflow-hidden ui-reveal">
            <div class="w-full overflow-hidden">
                <table class="w-full table-fixed border-collapse text-left text-[10px]">
                    <colgroup>
                        <col class="w-[10%]">
                        <col class="w-[24%]">
                        <col class="w-[12%]">
                        <col class="w-[10%]">
                        <col class="w-[7%]">
                        <col class="w-[7%]">
                        <col class="w-[8%]">
                        <col class="w-[13%]">
                        <col class="w-[9%]">
                    </colgroup>
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/70">
                            <th
                                class="px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã HP
                            </th>
                            <th
                                class="px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tên học phần
                            </th>
                            <th
                                class="px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Nhóm thi
                            </th>
                            <th
                                class="px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Bài chấm
                            </th>
                            <th
                                class="px-2 py-2 text-center text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Số câu
                            </th>
                            <th
                                class="px-2 py-2 text-center text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã đề
                            </th>
                            <th
                                class="px-2 py-2 text-center text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Đáp án
                            </th>
                            <th
                                class="px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Trạng thái
                            </th>
                            <th
                                class="px-2 py-2 text-right text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Thao tác
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($exams as $exam)
                            <tr class="group ui-row-reveal hover:bg-slate-50 dark:hover:bg-slate-900"
                                style="transition-delay: {{ min($loop->index * 35, 350) }}ms;">
                                <td class="max-w-0 px-2 py-2 align-middle">
                                    <span
                                        class="block truncate font-mono text-[11px] font-bold text-blue-700 dark:text-blue-300"
                                        title="{{ $exam->subject_code }}">
                                        {{ $exam->subject_code }}
                                    </span>
                                </td>

                                <td class="max-w-0 px-2 py-2 align-middle">
                                    <div class="block w-full truncate text-[12px] font-semibold text-slate-900 dark:text-slate-100"
                                        title="{{ $exam->subject_name }}">
                                        {{ $exam->subject_name }}
                                    </div>
                                    <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $exam->semester }} · {{ $exam->school_year }}
                                    </div>
                                </td>

                                <td class="max-w-0 px-2 py-2 align-middle text-[11px] text-slate-600 dark:text-slate-300">
                                    <div class="truncate" title="{{ $exam->exam_groups_count ?? 0 }} nhóm thi">
                                        {{ number_format($exam->exam_groups_count ?? 0) }} nhóm
                                    </div>
                                </td>

                                <td class="max-w-0 px-2 py-2 align-middle text-[11px] text-slate-600 dark:text-slate-300">
                                    {{ number_format($exam->submissions_count ?? 0) }} bài
                                </td>

                                <td class="px-2 py-2 text-center align-middle">
                                    <span
                                        class="inline-flex min-w-8 justify-center rounded-[2px] bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {{ $exam->question_count }}
                                    </span>
                                </td>

                                <td class="px-2 py-2 text-center align-middle">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                        {{ $exam->exam_codes_count }}
                                    </span>
                                </td>

                                <td class="px-2 py-2 text-center align-middle">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                        {{ $exam->answer_keys_count }}
                                    </span>
                                </td>

                                <td class="max-w-0 px-2 py-2 align-middle">
                                    @php
                                        $statusMap = [
                                            'draft' => [
                                                'Nháp',
                                                'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                            ],
                                            'ready' => [
                                                'Sẵn sàng',
                                                'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
                                            ],
                                            'grading' => [
                                                'Đang chấm',
                                                'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
                                            ],
                                            'reviewing' => [
                                                'Cần kiểm tra',
                                                'bg-orange-50 text-orange-700 dark:bg-orange-950 dark:text-orange-300',
                                            ],
                                            'completed' => [
                                                'Hoàn thành',
                                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                                            ],
                                            'published' => [
                                                'Đã công bố',
                                                'bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-300',
                                            ],
                                            'archived' => [
                                                'Lưu trữ',
                                                'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                            ],
                                        ];

                                        [$statusLabel, $statusClass] = $statusMap[$exam->status] ?? [
                                            'Không rõ',
                                            'bg-slate-100 text-slate-700',
                                        ];
                                    @endphp

                                    <span
                                        class="inline-flex max-w-full rounded-[2px] px-1.5 py-1 text-[9px] font-bold {{ $statusClass }}"
                                        title="{{ $statusLabel }}">
                                        <span class="truncate">{{ $statusLabel }}</span>
                                    </span>
                                </td>

                                <td class="max-w-0 px-2 py-2 align-middle">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('teacher.exams.show', $exam) }}"
                                            class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-500 hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-blue-950 dark:hover:text-blue-300"
                                            title="Xem chi tiết">
                                            <span class="material-symbols-outlined text-[16px]">visibility</span>
                                        </a>

                                        @if ($canUpdateExam)
                                        <a href="{{ route('teacher.exams.edit', $exam) }}"
                                            class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                                            title="Sửa">
                                            <span class="material-symbols-outlined text-[16px]">edit</span>
                                        </a>
                                        @endif

                                        @if ($canDeleteExam)
                                        <form method="POST" action="{{ route('teacher.exams.destroy', $exam) }}"
                                            class="js-delete-exam-form">
                                            @csrf
                                            @method('DELETE')

                                            <button type="button"
                                                class="js-delete-exam-btn ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-[2px] text-slate-500 hover:bg-red-50 hover:text-red-700 dark:text-slate-300 dark:hover:bg-red-950 dark:hover:text-red-300"
                                                data-exam-name="{{ $exam->subject_name }}" title="Xóa">
                                                <span class="material-symbols-outlined text-[16px]">delete</span>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-12 text-center">
                                    <div class="ui-reveal-scale mx-auto flex max-w-[360px] flex-col items-center">
                                        <div
                                            class="flex h-12 w-12 items-center justify-center rounded-[2px] bg-slate-100 text-slate-400 dark:bg-slate-800">
                                            <span class="material-symbols-outlined text-[26px]">description</span>
                                        </div>

                                        <h3 class="mt-3 text-[14px] font-bold text-slate-800 dark:text-slate-100">
                                            Chưa có kỳ thi nào
                                        </h3>

                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Tạo kỳ thi đầu tiên để nhập đáp án và chấm phiếu OMR.
                                        </p>

                                        @if ($canCreateExam)
                                        <a href="{{ route('teacher.exams.create') }}"
                                            class="app-btn-primary ui-hover-lift mt-4">
                                            <span class="material-symbols-outlined text-[15px]">add</span>
                                            Tạo kỳ thi mới
                                        </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($exams->hasPages())
                <div class="ui-reveal border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $exams->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.js-delete-exam-btn').forEach((button) => {
                button.addEventListener('click', () => {
                    const form = button.closest('form');
                    const examName = button.dataset.examName || 'kỳ thi này';

                    openConfirmModal({
                        title: 'Xác nhận xóa kỳ thi',
                        message: `Bạn có chắc chắn muốn xóa "${examName}" không? Chỉ kỳ thi ở trạng thái nháp mới được xóa.`,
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

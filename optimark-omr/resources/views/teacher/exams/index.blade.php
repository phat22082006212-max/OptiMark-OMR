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

            <div class="flex flex-wrap items-center gap-2">
                @if ($canDeleteExam)
                    <a href="{{ route('teacher.trash.index') }}" class="app-btn-secondary">
                        <x-icon name="delete" class="text-[15px]" />
                        Thùng rác
                    </a>
                @endif

                @if ($canCreateExam)
                    <a href="{{ route('teacher.exams.create') }}" class="app-btn-primary ui-hover-lift">
                        <x-icon name="add" class="text-[15px]" />
                        Tạo kỳ thi mới
                    </a>
                @endif
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('teacher.exams.index') }}" data-auto-filter="exams-filter"
            data-results-target="#exams-results" class="app-card ui-reveal">
            <div class="app-card-body">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_auto] md:items-end">
                    <div>
                        <label
                            class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Tìm kiếm
                        </label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[16px] text-slate-400" />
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
                        <a href="{{ route('teacher.exams.index') }}" class="app-btn-secondary">
                            <x-icon name="refresh" class="text-[15px]" />
                            Xóa lọc
                        </a>
                    </div>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div id="exams-results" class="app-card overflow-hidden ui-reveal">
            @if ($canDeleteExam)
                <div data-bulk-bar="exams"
                    class="m-3 hidden items-center justify-between gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 dark:border-sky-900 dark:bg-sky-950/40">
                    <span class="text-[12px] font-bold text-sky-800 dark:text-sky-200">
                        Đã chọn <span data-bulk-count="exams">0</span> kỳ thi
                    </span>
                    <form data-bulk-form="exams" method="POST" action="{{ route('teacher.exams.bulk-destroy') }}">
                        @csrf
                        <span data-bulk-inputs="exams"></span>
                        <button type="button" data-bulk-submit="exams"
                            data-confirm-title="Xóa các kỳ thi đã chọn?"
                            data-confirm-message="Sẽ chuyển {n} kỳ thi nháp vào thùng rác (có thể khôi phục)."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-red-600 px-3 text-[11px] font-semibold text-white hover:bg-red-700">
                            <x-icon name="delete" class="text-[14px]" />
                            Xóa đã chọn
                        </button>
                    </form>
                </div>
            @endif

            <div class="hidden max-h-[70vh] w-full overflow-auto rounded-lg border border-slate-100 md:block dark:border-slate-800">
                <table class="w-full min-w-[920px] table-fixed border-collapse text-left text-[10px]">
                    <colgroup>
                        @if ($canDeleteExam)
                            <col class="md:w-[4%]">
                        @endif
                        <col class="hidden md:table-column md:w-[10%]">
                        <col class="w-[55%] md:w-[20%]">
                        <col class="hidden md:table-column md:w-[12%]">
                        <col class="hidden md:table-column md:w-[10%]">
                        <col class="hidden md:table-column md:w-[7%]">
                        <col class="hidden md:table-column md:w-[7%]">
                        <col class="hidden md:table-column md:w-[8%]">
                        <col class="w-[25%] md:w-[13%]">
                        <col class="w-[20%] md:w-[9%]">
                    </colgroup>
                    <thead class="sticky top-0 z-10 bg-slate-50 shadow-[0_1px_0_rgba(15,23,42,0.06)] dark:bg-slate-900/70">
                        <tr class="border-b border-slate-200 dark:border-slate-800">
                            @if ($canDeleteExam)
                                <th class="px-2 py-2">
                                    <input type="checkbox" data-bulk-all="exams"
                                        class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                </th>
                            @endif
                            <th
                                class="col-secondary px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã HP
                            </th>
                            <th
                                class="px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Tên học phần
                            </th>
                            <th
                                class="col-secondary px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Nhóm thi
                            </th>
                            <th
                                class="col-secondary px-2 py-2 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Bài chấm
                            </th>
                            <th
                                class="col-secondary px-2 py-2 text-center text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Số câu
                            </th>
                            <th
                                class="col-secondary px-2 py-2 text-center text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Mã đề
                            </th>
                            <th
                                class="col-secondary px-2 py-2 text-center text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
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
                                @if ($canDeleteExam)
                                    <td class="px-2 py-2 align-middle">
                                        @if ($exam->status === 'draft')
                                            <input type="checkbox" data-bulk-item="exams" value="{{ $exam->id }}"
                                                class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                        @endif
                                    </td>
                                @endif
                                <td class="col-secondary max-w-0 px-2 py-2 align-middle">
                                    <span
                                        class="block truncate font-mono text-[11px] font-bold text-sky-700 dark:text-sky-300"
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
                                        <span class="font-mono font-bold text-sky-700 md:hidden dark:text-sky-300">{{ $exam->subject_code }}</span>
                                        <span class="md:hidden"> · </span>{{ $exam->semester }} · {{ $exam->school_year }}
                                    </div>
                                </td>

                                <td class="col-secondary max-w-0 px-2 py-2 align-middle text-[11px] text-slate-600 dark:text-slate-300">
                                    <div class="truncate" title="{{ $exam->exam_groups_count ?? 0 }} nhóm thi">
                                        {{ number_format($exam->exam_groups_count ?? 0) }} nhóm
                                    </div>
                                </td>

                                <td class="col-secondary max-w-0 px-2 py-2 align-middle text-[11px] text-slate-600 dark:text-slate-300">
                                    {{ number_format($exam->submissions_count ?? 0) }} bài
                                </td>

                                <td class="col-secondary px-2 py-2 text-center align-middle">
                                    <span
                                        class="inline-flex min-w-8 justify-center rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {{ $exam->question_count }}
                                    </span>
                                </td>

                                <td class="col-secondary px-2 py-2 text-center align-middle">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                        {{ $exam->exam_codes_count }}
                                    </span>
                                </td>

                                <td class="col-secondary px-2 py-2 text-center align-middle">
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
                                                'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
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
                                        class="inline-flex max-w-full rounded-lg px-1.5 py-1 text-[9px] font-bold {{ $statusClass }}"
                                        title="{{ $statusLabel }}">
                                        <span class="truncate">{{ $statusLabel }}</span>
                                    </span>
                                </td>

                                <td class="max-w-0 px-2 py-2 align-middle">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('teacher.exams.show', $exam) }}"
                                            class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-500 hover:bg-sky-50 hover:text-sky-700 dark:text-slate-300 dark:hover:bg-sky-950 dark:hover:text-sky-300"
                                            title="Xem chi tiết">
                                            <x-icon name="visibility" class="text-[16px]" />
                                        </a>

                                        @if ($canUpdateExam)
                                        <a href="{{ route('teacher.exams.edit', $exam) }}"
                                            class="ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                                            title="Sửa">
                                            <x-icon name="edit" class="text-[16px]" />
                                        </a>
                                        @endif

                                        @if ($canDeleteExam)
                                        <form method="POST" action="{{ route('teacher.exams.destroy', $exam) }}"
                                            class="js-delete-exam-form">
                                            @csrf
                                            @method('DELETE')

                                            <button type="button"
                                                class="js-delete-exam-btn ui-hover-lift inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700 dark:text-slate-300 dark:hover:bg-red-950 dark:hover:text-red-300"
                                                data-exam-name="{{ $exam->subject_name }}" title="Xóa">
                                                <x-icon name="delete" class="text-[16px]" />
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
                                            class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800">
                                            <x-icon name="description" class="text-[26px]" />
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
                                            <x-icon name="add" class="text-[15px]" />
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

            <div class="space-y-2 p-3 md:hidden">
                @forelse ($exams as $exam)
                    @php
                        $statusMap = [
                            'draft' => ['Nháp', 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'],
                            'ready' => ['Sẵn sàng', 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300'],
                            'grading' => ['Đang chấm', 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300'],
                            'reviewing' => ['Cần kiểm tra', 'bg-orange-50 text-orange-700 dark:bg-orange-950 dark:text-orange-300'],
                            'completed' => ['Hoàn thành', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'],
                            'published' => ['Đã công bố', 'bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-300'],
                            'archived' => ['Lưu trữ', 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'],
                        ];
                        [$statusLabel, $statusClass] = $statusMap[$exam->status] ?? ['Không rõ', 'bg-slate-100 text-slate-700'];
                    @endphp

                    <div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-2.5">
                                @if ($canDeleteExam && $exam->status === 'draft')
                                    <input type="checkbox" data-bulk-item="exams" value="{{ $exam->id }}"
                                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-600 dark:bg-slate-900">
                                @endif
                                <div class="min-w-0">
                                    <div class="text-[13px] font-semibold leading-snug text-slate-900 dark:text-slate-100">
                                        {{ $exam->subject_name }}
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span class="font-mono font-bold text-sky-700 dark:text-sky-300">{{ $exam->subject_code }}</span>
                                        · {{ $exam->semester }} · {{ $exam->school_year }}
                                    </div>
                                </div>
                            </div>

                            <span class="inline-flex shrink-0 rounded-lg px-2 py-1 text-[10px] font-bold {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <span>{{ number_format($exam->exam_groups_count ?? 0) }} nhóm</span>
                            <span>{{ number_format($exam->submissions_count ?? 0) }} bài</span>
                            <span>{{ $exam->question_count }} câu</span>
                        </div>

                        <div class="mt-2.5 flex items-center justify-end gap-1 border-t border-slate-100 pt-2.5 dark:border-slate-800">
                            <a href="{{ route('teacher.exams.show', $exam) }}"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                title="Xem chi tiết">
                                <x-icon name="visibility" class="text-[15px]" />
                            </a>

                            @if ($canUpdateExam)
                                <a href="{{ route('teacher.exams.edit', $exam) }}"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                    title="Sửa">
                                    <x-icon name="edit" class="text-[15px]" />
                                </a>
                            @endif

                            @if ($canDeleteExam)
                                <form method="POST" action="{{ route('teacher.exams.destroy', $exam) }}"
                                    class="js-delete-exam-form">
                                    @csrf
                                    @method('DELETE')

                                    <button type="button"
                                        class="js-delete-exam-btn inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                        data-exam-name="{{ $exam->subject_name }}" title="Xóa">
                                        <x-icon name="delete" class="text-[15px]" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div class="text-[13px] font-bold text-slate-800 dark:text-slate-100">Chưa có kỳ thi nào</div>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Tạo kỳ thi đầu tiên để nhập đáp án và chấm phiếu OMR.
                        </p>
                        @if ($canCreateExam)
                            <a href="{{ route('teacher.exams.create') }}" class="app-btn-primary mt-3">
                                <x-icon name="add" class="text-[15px]" />
                                Tạo kỳ thi mới
                            </a>
                        @endif
                    </div>
                @endforelse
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
            document.addEventListener('click', (event) => {
                const button = event.target.closest('.js-delete-exam-btn');

                if (!button) {
                    return;
                }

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
    </script>
@endsection

@extends('layouts.app')

@section('page_title', 'Thùng rác kỳ thi')

@section('content')
    <div class="space-y-4">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => route('teacher.dashboard'), 'icon' => 'home'],
            ['label' => 'Kỳ thi của tôi', 'url' => route('teacher.exams.index')],
            ['label' => 'Thùng rác'],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-amber-100 opacity-60 blur-2xl dark:bg-amber-900/40"></div>
                <div class="relative flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                <x-icon name="delete" class="text-[14px]" />
                                Thùng rác
                            </span>
                            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($exams->total()) }} kỳ thi
                            </span>
                        </div>
                        <h1 class="text-[20px] font-extrabold text-slate-900 dark:text-slate-100">Kỳ thi đã xóa</h1>
                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Khôi phục kỳ thi sẽ <b>khôi phục kèm</b> mã đề, đáp án, nhóm thi và bài chấm. Xóa vĩnh viễn là
                            <b>không thể hoàn tác</b>.
                        </p>
                    </div>
                    <a href="{{ route('teacher.exams.index') }}"
                        class="inline-flex h-8 w-fit items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <x-icon name="arrow_back" class="text-[15px]" />
                        Kỳ thi của tôi
                    </a>
                </div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-body">
                @forelse ($exams as $exam)
                    <div class="mb-2 flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-3 last:mb-0 lg:flex-row lg:items-center lg:justify-between dark:border-slate-800 dark:bg-slate-900">
                        <div class="min-w-0">
                            <div class="truncate text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="font-mono text-sky-700 dark:text-sky-300">{{ $exam->subject_code }}</span>
                                · {{ $exam->subject_name }}
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                <span>{{ $exam->semester ?: '--' }} · {{ $exam->school_year ?: '--' }}</span>
                                <span>{{ $exam->exam_codes_count }} mã đề</span>
                                <span>{{ $exam->exam_groups_count }} nhóm</span>
                                <span>{{ $exam->submissions_count }} bài chấm</span>
                                <span>Đã xóa: {{ optional($exam->deleted_at)->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('teacher.trash.exams.restore', $exam->id) }}">
                                @csrf
                                <button type="submit"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-emerald-200 bg-white px-3 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                    <x-icon name="restart_alt" class="text-[14px]" />
                                    Khôi phục
                                </button>
                            </form>

                            <form id="force-exam-{{ $exam->id }}" method="POST"
                                action="{{ route('teacher.trash.exams.force', $exam->id) }}">
                                @csrf @method('DELETE')
                                <button type="button" data-trash-confirm="force-exam-{{ $exam->id }}"
                                    data-confirm-title="Xóa vĩnh viễn kỳ thi?"
                                    data-confirm-message="Kỳ thi {{ $exam->subject_code }} cùng toàn bộ mã đề, đáp án, nhóm thi và bài chấm sẽ bị xóa vĩnh viễn, không thể hoàn tác."
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                    title="Xóa vĩnh viễn">
                                    <x-icon name="delete" class="text-[15px]" />
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-8 text-center dark:border-slate-700 dark:bg-slate-950">
                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 dark:border-slate-800 dark:bg-slate-900">
                            <x-icon name="delete" class="text-[24px]" />
                        </div>
                        <div class="mt-3 text-[13px] font-bold text-slate-900 dark:text-slate-100">Thùng rác trống</div>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Chưa có kỳ thi nào bị xóa.</p>
                    </div>
                @endforelse

                @if ($exams->hasPages())
                    <div class="mt-3">{{ $exams->links() }}</div>
                @endif
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-trash-confirm]');
                if (!button) return;

                const form = document.getElementById(button.dataset.trashConfirm);
                if (!form || typeof openConfirmModal !== 'function') return;

                openConfirmModal({
                    title: button.dataset.confirmTitle || 'Xóa vĩnh viễn?',
                    message: button.dataset.confirmMessage || 'Thao tác này không thể hoàn tác.',
                    confirmText: 'Xóa vĩnh viễn',
                    cancelText: 'Hủy',
                    type: 'danger',
                    onConfirm: () => form.submit(),
                });
            });
        });
    </script>
@endsection

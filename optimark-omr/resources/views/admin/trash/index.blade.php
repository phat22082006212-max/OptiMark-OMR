@extends('layouts.app')

@section('page_title', 'Thùng rác')

@section('content')
    <div class="space-y-4">
        <x-breadcrumb :items="[
            ['label' => 'Admin Dashboard', 'url' => route('admin.dashboard'), 'icon' => 'admin_panel_settings'],
            ['label' => 'Thùng rác'],
        ]" />

        <section class="app-card overflow-hidden ui-reveal">
            <div class="relative px-4 py-4">
                <div class="absolute right-0 top-0 h-24 w-24 bg-amber-100 opacity-60 blur-2xl dark:bg-amber-900/40"></div>
                <div class="relative flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                <x-icon name="delete" class="text-[14px]" />
                                Thùng rác
                            </span>
                            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ number_format($summary['students']) }} sinh viên · {{ number_format($summary['subjects']) }} học phần
                            </span>
                        </div>
                        <h1 class="text-[22px] font-extrabold text-slate-900 dark:text-slate-100">Thùng rác hệ thống</h1>
                        <p class="mt-1 max-w-[760px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                            Dữ liệu đã xóa được giữ tạm ở đây. Bạn có thể <b>khôi phục</b> hoặc <b>xóa vĩnh viễn</b>.
                            Xóa vĩnh viễn là <b>không thể hoàn tác</b>.
                        </p>
                    </div>
                    <a href="{{ route('admin.students.index') }}"
                        class="inline-flex h-8 w-fit items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <x-icon name="arrow_back" class="text-[15px]" />
                        Kho sinh viên
                    </a>
                </div>
            </div>
        </section>

        {{-- SINH VIÊN --}}
        <section class="app-card ui-reveal">
            <div class="app-card-header flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <x-icon name="groups" class="text-[17px] text-sky-700 dark:text-sky-300" />
                    Sinh viên đã xóa ({{ number_format($summary['students']) }})
                </h2>
                @if ($summary['students'] > 0)
                    <form id="empty-students" method="POST" action="{{ route('admin.trash.empty', 'student') }}">
                        @csrf @method('DELETE')
                        <button type="button" data-trash-confirm="empty-students"
                            data-confirm-title="Dọn sạch sinh viên trong thùng rác?"
                            data-confirm-message="Toàn bộ sinh viên trong thùng rác sẽ bị xóa vĩnh viễn, không thể hoàn tác."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-red-200 bg-white px-3 text-[11px] font-semibold text-red-600 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <x-icon name="delete" class="text-[14px]" />
                            Dọn sạch
                        </button>
                    </form>
                @endif
            </div>

            <div class="app-card-body">
                @forelse ($students as $student)
                    <div class="mb-2 flex flex-col gap-2 rounded-lg border border-slate-200 bg-white p-3 last:mb-0 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
                        <div class="min-w-0">
                            <div class="truncate text-[13px] font-bold text-slate-900 dark:text-slate-100">
                                {{ $student->full_name ?: trim(($student->last_name ?? '') . ' ' . ($student->first_name ?? '')) ?: '--' }}
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 text-[11px] text-slate-500 dark:text-slate-400">
                                <span class="font-mono font-bold text-sky-700 dark:text-sky-300">{{ $student->student_code }}</span>
                                <span>Lớp: {{ $student->class_code ?: '--' }}</span>
                                <span>Đã xóa: {{ optional($student->deleted_at)->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('admin.trash.restore', ['type' => 'student', 'id' => $student->id]) }}">
                                @csrf
                                <button type="submit"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-emerald-200 bg-white px-3 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                    <x-icon name="restart_alt" class="text-[14px]" />
                                    Khôi phục
                                </button>
                            </form>

                            <form id="force-student-{{ $student->id }}" method="POST"
                                action="{{ route('admin.trash.force', ['type' => 'student', 'id' => $student->id]) }}">
                                @csrf @method('DELETE')
                                <button type="button" data-trash-confirm="force-student-{{ $student->id }}"
                                    data-confirm-title="Xóa vĩnh viễn sinh viên?"
                                    data-confirm-message="Sinh viên {{ $student->full_name ?: $student->student_code }} sẽ bị xóa vĩnh viễn, không thể hoàn tác."
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                    title="Xóa vĩnh viễn">
                                    <x-icon name="delete" class="text-[15px]" />
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-[12px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                        Không có sinh viên nào trong thùng rác.
                    </div>
                @endforelse

                @if ($students->hasPages())
                    <div class="mt-3">{{ $students->links() }}</div>
                @endif
            </div>
        </section>

        {{-- HỌC PHẦN --}}
        <section class="app-card ui-reveal">
            <div class="app-card-header flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <x-icon name="menu_book" class="text-[17px] text-sky-700 dark:text-sky-300" />
                    Học phần đã xóa ({{ number_format($summary['subjects']) }})
                </h2>
                @if ($summary['subjects'] > 0)
                    <form id="empty-subjects" method="POST" action="{{ route('admin.trash.empty', 'subject') }}">
                        @csrf @method('DELETE')
                        <button type="button" data-trash-confirm="empty-subjects"
                            data-confirm-title="Dọn sạch học phần trong thùng rác?"
                            data-confirm-message="Toàn bộ học phần trong thùng rác sẽ bị xóa vĩnh viễn, không thể hoàn tác."
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-red-200 bg-white px-3 text-[11px] font-semibold text-red-600 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300">
                            <x-icon name="delete" class="text-[14px]" />
                            Dọn sạch
                        </button>
                    </form>
                @endif
            </div>

            <div class="app-card-body">
                @forelse ($subjects as $subject)
                    <div class="mb-2 flex flex-col gap-2 rounded-lg border border-slate-200 bg-white p-3 last:mb-0 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
                        <div class="min-w-0">
                            <div class="font-mono text-[12px] font-extrabold text-sky-700 dark:text-sky-300">{{ $subject->subject_code }}</div>
                            <div class="mt-0.5 truncate text-[13px] font-bold text-slate-900 dark:text-slate-100">{{ $subject->subject_name }}</div>
                            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Đã xóa: {{ optional($subject->deleted_at)->format('d/m/Y H:i') }}</div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('admin.trash.restore', ['type' => 'subject', 'id' => $subject->id]) }}">
                                @csrf
                                <button type="submit"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-emerald-200 bg-white px-3 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-slate-900 dark:text-emerald-300">
                                    <x-icon name="restart_alt" class="text-[14px]" />
                                    Khôi phục
                                </button>
                            </form>

                            <form id="force-subject-{{ $subject->id }}" method="POST"
                                action="{{ route('admin.trash.force', ['type' => 'subject', 'id' => $subject->id]) }}">
                                @csrf @method('DELETE')
                                <button type="button" data-trash-confirm="force-subject-{{ $subject->id }}"
                                    data-confirm-title="Xóa vĩnh viễn học phần?"
                                    data-confirm-message="Học phần {{ $subject->subject_code }} sẽ bị xóa vĩnh viễn, không thể hoàn tác."
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300"
                                    title="Xóa vĩnh viễn">
                                    <x-icon name="delete" class="text-[15px]" />
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-[12px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                        Không có học phần nào trong thùng rác.
                    </div>
                @endforelse

                @if ($subjects->hasPages())
                    <div class="mt-3">{{ $subjects->links() }}</div>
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

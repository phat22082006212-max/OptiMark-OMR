@extends('layouts.app')

@section('header_title', 'Danh sách Kỳ thi')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <h2 class="text-3xl font-extrabold text-primary tracking-tight">Danh sách Kỳ thi</h2>
                <p class="text-on-surface-variant">Quản lý các học phần và kỳ thi của bạn</p>
            </div>
            <a href="{{ route('exams.create') }}"
                class="px-6 py-2.5 bg-primary text-white font-bold rounded-sm flex items-center gap-2 shadow-lg hover:scale-[1.02] active:scale-95 transition-all">
                <span class="material-symbols-outlined text-xl">add</span> Tạo Kỳ thi mới
            </a>
        </div>

        <div class="bg-surface-container-lowest rounded-sm shadow-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-6 py-4 text-xs font-bold uppercase tracking-widest text-on-surface-variant">Mã HP</th>
                        <th class="px-6 py-4 text-xs font-bold uppercase tracking-widest text-on-surface-variant">Tên học
                            phần</th>
                        <th class="px-6 py-4 text-xs font-bold uppercase tracking-widest text-on-surface-variant">Nhóm/Lớp
                        </th>
                        <th class="px-6 py-4 text-xs font-bold uppercase tracking-widest text-on-surface-variant">Ngày thi
                        </th>
                        <th class="px-6 py-4 text-xs font-bold uppercase tracking-widest text-on-surface-variant">Mã đề</th>
                        <th
                            class="px-6 py-4 text-xs font-bold uppercase tracking-widest text-on-surface-variant text-right">
                            Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($exams ?? [] as $exam)
                        <tr class="hover:bg-slate-50 transition-colors group">
                            <td class="px-6 py-4 text-sm font-bold text-primary">{{ $exam->subject_code }}</td>
                            <td class="px-6 py-4 text-sm">{{ $exam->subject }}</td>
                            <td class="px-6 py-4 text-sm text-on-surface-variant">{{ $exam->group }}</td>
                            <td class="px-6 py-4 text-sm text-on-surface-variant">
                                {{ $exam->exam_date ? date('d/m/Y', strtotime($exam->exam_date)) : 'N/A' }}
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex items-center justify-center px-2.5 py-1 rounded-sm bg-secondary-container text-on-secondary-container text-xs font-bold">
                                    {{ $exam->exam_codes_count }} mã đề
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div
                                    class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-all duration-200">
                                    <a href="{{ route('exams.show', $exam->id) }}"
                                        class="p-1.5 hover:bg-white rounded-sm text-on-surface-variant hover:text-primary transition-colors shadow-sm border border-transparent hover:border-slate-200">
                                        <span class="material-symbols-outlined text-lg">visibility</span>
                                    </a>
                                    <form action="{{ route('exams.destroy', $exam->id) }}" method="POST"
                                        onsubmit="event.preventDefault(); openConfirmModal('Bạn có chắc chắn muốn xóa kỳ thi này không? Toàn bộ dữ liệu liên quan sẽ bị mất.', this);">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="p-1.5 hover:bg-white rounded-sm text-on-surface-variant hover:text-error transition-colors shadow-sm border border-transparent hover:border-slate-200">
                                            <span class="material-symbols-outlined text-lg">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant">
                                Chưa có kỳ thi nào. Hãy tạo kỳ thi đầu tiên!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

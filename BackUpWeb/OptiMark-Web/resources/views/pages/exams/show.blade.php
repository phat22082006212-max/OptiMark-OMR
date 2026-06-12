@extends('layouts.app')

@section('header_title', 'Chi tiết Kỳ thi')

@section('content')
    <div class="space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('exams.index') }}"
                    class="w-10 h-10 flex items-center justify-center rounded-sm hover:bg-slate-200/50 transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <div>
                    <h2 class="text-3xl font-extrabold text-primary tracking-tight">{{ $exam->subject }}</h2>
                    <p class="text-on-surface-variant">Mã HP: {{ $exam->subject_code }} | Lớp: {{ $exam->group }}</p>
                </div>
            </div>
            <a href="{{ asset('templates/Mau_2_5_Phieu_tra_loi_trac_nghiem.docx') }}" download
                class="px-6 py-2.5 bg-surface-container-high text-on-surface font-bold rounded-sm flex items-center gap-2 hover:bg-slate-200 transition-all">
                <span class="material-symbols-outlined text-xl">file_download</span> Tải mẫu OMR
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-1">
                <div class="bg-surface-container-lowest p-6 rounded-sm shadow-sm border border-slate-100 sticky top-24">
                    <h3 class="text-lg font-bold text-primary mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary">add_circle</span> Thêm Mã đề mới
                    </h3>
                    <form action="{{ route('exam-codes.store', $exam->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Mã đề (VD:
                                101, 102...)</label>
                            <input name="code" type="text" value="{{ old('code') }}"
                                class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-primary-container"
                                placeholder="Nhập mã đề..." required />
                            @error('code')
                                <p class="text-error text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                            class="w-full py-3 bg-primary text-white font-bold rounded-sm shadow-lg hover:scale-[1.02] transition-all">
                            Xác nhận thêm
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-2 space-y-4">
                <h3 class="text-lg font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-secondary">inventory_2</span> Danh sách Mã đề hiện có
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse ($exam->examCodes as $examCode)
                        <div
                            class="bg-surface-container-lowest p-5 rounded-sm shadow-sm border-l-4 border-secondary flex flex-col justify-between gap-4">
                            <div>
                                <p class="text-[7.7px] font-bold text-secondary uppercase tracking-wider">Mã đề:
                                    {{ $examCode->code }}</p>
                                <h4 class="text-lg font-bold text-primary">Đề chính thức</h4>
                                <p class="text-sm mt-1">
                                    @if ($examCode->answerKeys()->count() == 40)
                                        <span class="text-emerald-600 font-bold flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">check_circle</span> Đã có đáp án
                                        </span>
                                    @else
                                        <span class="text-error font-bold flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">pending</span> Chưa có đáp án
                                        </span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('answer-keys.create', $examCode->id) }}"
                                    class="flex-1 text-center py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold rounded-sm transition-colors">
                                    {{ $examCode->answerKeys()->count() == 50 ? 'Sửa đáp án' : 'Thiết lập đáp án' }}
                                </a>
                                <form action="{{ route('exam-codes.destroy', $examCode->id) }}" method="POST"
                                    onsubmit="event.preventDefault(); openConfirmModal('Bạn có chắc chắn muốn xóa mã đề này không?', this);">
                                    @csrf @method('DELETE')
                                    <button class="p-2 bg-red-50 text-error rounded-sm hover:bg-red-100 transition-colors">
                                        <span class="material-symbols-outlined text-lg">delete</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div
                            class="col-span-full py-12 text-center bg-slate-50 rounded-sm border-2 border-dashed border-slate-200">
                            <p class="text-on-surface-variant font-medium">Chưa có mã đề nào. Hãy dùng form bên trái để
                                thêm.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

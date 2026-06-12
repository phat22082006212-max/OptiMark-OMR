@extends('layouts.app')

@section('header_title', 'Tạo Kỳ thi')

@section('content')
    <div class="w-full">
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 items-start">
            <div class="xl:col-span-1 space-y-6 sticky top-24">

                {{-- Box Tiêu đề --}}
                <div
                    class="bg-surface-container-lowest p-6 rounded-sm shadow-sm border border-slate-100 flex items-start gap-4">
                    <a href="{{ route('exams.index') }}"
                        class="w-10 h-10 flex-shrink-0 flex items-center justify-center rounded-sm bg-slate-50 hover:bg-primary hover:text-white transition-colors text-slate-600">
                        <span class="material-symbols-outlined">arrow_back</span>
                    </a>
                    <div>
                        <p class="text-[10px] font-bold text-on-surface-variant tracking-widest uppercase mb-1">Quản lý học
                            phần</p>
                        <h2 class="text-3xl font-extrabold text-primary tracking-tight leading-none mb-2">Tạo Kỳ thi</h2>
                        <p class="text-sm text-secondary font-medium">Thêm thông tin cơ bản cho học phần mới</p>
                    </div>
                </div>

                {{-- Box Hướng dẫn / Tips --}}
                <div class="bg-primary-container/10 border-2 border-dashed border-primary/30 rounded-sm p-6 space-y-4">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-12 h-12 bg-white rounded-sm flex items-center justify-center shadow-sm text-primary flex-shrink-0">
                            <span class="material-symbols-outlined text-3xl"
                                style="font-variation-settings: 'FILL' 1">lightbulb</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-primary">Mẹo nhỏ</h4>
                            <p class="text-xs text-on-surface-variant mt-1">Mỗi kỳ thi có thể tạo nhiều mã đề khác nhau. Bạn
                                sẽ thiết lập các mã đề và đáp án sau khi lưu thông tin này.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="xl:col-span-2">
                <form action="{{ route('exams.store') }}" method="POST"
                    class="bg-surface-container-lowest rounded-sm shadow-sm border border-slate-100 overflow-hidden flex flex-col">
                    @csrf

                    <div class="px-8 py-5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary">feed</span>
                        <h3 class="text-lg font-bold text-primary">Biểu mẫu thông tin</h3>
                    </div>

                    <div class="p-8 space-y-6">
                        {{-- Hàng 1: Tên môn học --}}
                        <div>
                            <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Tên môn học
                                <span class="text-error">*</span></label>
                            <input name="subject" value="{{ old('subject') }}"
                                class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                type="text" required placeholder="VD: Lập trình nhúng..." />
                            @error('subject')
                                <p class="text-error text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Hàng 2: Mã HP & Số tín chỉ --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Mã học
                                    phần <span class="text-error">*</span></label>
                                <input name="subject_code" value="{{ old('subject_code') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                    type="text" required placeholder="VD: IT3011" />
                                @error('subject_code')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Số tín
                                    chỉ <span class="text-error">*</span></label>
                                <input name="credits" value="{{ old('credits') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                    type="number" min="1" required placeholder="VD: 3" />
                                @error('credits')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Hàng 3: Nhóm/Lớp & Học kỳ --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Nhóm /
                                    Lớp <span class="text-error">*</span></label>
                                <input name="group" value="{{ old('group') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                    type="text" required placeholder="VD: L01 - Nhóm 2" />
                                @error('group')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Học kỳ
                                    <span class="text-error">*</span></label>
                                <input name="semester" value="{{ old('semester') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                    type="text" required placeholder="VD: 2023.2" />
                                @error('semester')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Hàng 4: Chi tiết thi --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Ngày thi
                                    <span class="text-error">*</span></label>
                                <input name="exam_date" value="{{ old('exam_date') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container text-slate-600"
                                    type="date" required />
                                @error('exam_date')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Ca
                                    thi</label>
                                <input name="exam_shift" value="{{ old('exam_shift') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                    type="text" placeholder="VD: Ca 1" />
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Phòng
                                    thi</label>
                                <input name="room" value="{{ old('room') }}"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                    type="text" placeholder="VD: D3-501" />
                            </div>
                        </div>
                    </div>

                    {{-- Thanh nút hành động (Dính dưới cùng Form) --}}
                    <div class="p-6 bg-slate-50 border-t border-slate-200 flex justify-end gap-3">
                        <a href="{{ route('exams.index') }}"
                            class="px-6 py-2.5 font-bold text-slate-600 hover:bg-slate-200 rounded-sm transition-all border border-slate-300">
                            Hủy
                        </a>
                        <button type="submit"
                            class="px-8 py-2.5 bg-primary text-white font-bold rounded-sm shadow-md hover:bg-primary/90 hover:scale-[1.02] transition-all flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">save</span> Lưu Kỳ thi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

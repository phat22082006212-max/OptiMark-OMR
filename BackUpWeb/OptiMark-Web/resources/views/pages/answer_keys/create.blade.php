@extends('layouts.app')

@section('header_title', 'Thiết lập Đáp án')

@section('content')
    <div class="w-full">
        <div class="grid grid-cols-1 xl:grid-cols-4 gap-8 items-start">
            <div class="xl:col-span-1 space-y-6 sticky top-24">

                {{-- Box Tiêu đề --}}
                <div
                    class="bg-surface-container-lowest p-6 rounded-sm shadow-sm border border-slate-100 flex items-start gap-4">
                    <a href="{{ route('exams.show', $exam_code->exam_id) }}"
                        class="w-10 h-10 flex-shrink-0 flex items-center justify-center rounded-sm bg-slate-50 hover:bg-primary hover:text-white transition-colors text-slate-600">
                        <span class="material-symbols-outlined">arrow_back</span>
                    </a>
                    <div>
                        <p class="text-[10px] font-bold text-on-surface-variant tracking-widest uppercase mb-1">Thiết lập đáp
                            án</p>
                        <h2 class="text-3xl font-extrabold text-primary tracking-tight leading-none mb-2">Mã đề:
                            {{ $exam_code->code }}</h2>
                        <p class="text-sm text-secondary font-medium">{{ $exam_code->exam->subject }}</p>
                    </div>
                </div>

                {{-- Khu vực Quét AI --}}
                <div class="bg-primary-container/10 border-2 border-dashed border-primary/30 rounded-sm p-6 space-y-4">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-12 h-12 bg-white rounded-sm flex items-center justify-center shadow-sm text-primary flex-shrink-0">
                            <span class="material-symbols-outlined text-3xl"
                                style="font-variation-settings: 'FILL' 1">auto_fix_high</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-primary">Có ảnh đáp án mẫu?</h4>
                            <p class="text-xs text-on-surface-variant mt-1">Dùng AI tự động nhận diện từ ảnh chụp.</p>
                        </div>
                    </div>
                    <input type="file" id="ai_scan_input" class="hidden" accept="image/jpeg, image/png, image/jpg">
                    <button type="button" id="btn_ai_scan"
                        class="w-full py-3 bg-primary text-white font-bold rounded-sm shadow-md hover:scale-[1.02] transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-lg">linked_camera</span> Quét bằng AI
                    </button>
                </div>

                {{-- Thông báo lỗi --}}
                @if ($errors->any())
                    <div
                        class="p-4 bg-error-container border border-error/20 text-on-error-container rounded-sm flex items-start gap-3">
                        <span class="material-symbols-outlined text-error">error</span>
                        <p class="text-sm font-bold mt-0.5">Vui lòng chọn đầy đủ đáp án cho tất cả 40 câu hỏi!</p>
                    </div>
                @endif
            </div>
            <div class="xl:col-span-3">
                <form action="{{ route('answer-keys.store', $exam_code->id) }}" method="POST"
                    class="bg-surface-container-lowest rounded-sm shadow-sm border border-slate-100 overflow-hidden flex flex-col">
                    @csrf

                    <div class="px-8 py-5 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined text-secondary">checklist</span> Bảng điền đáp án
                        </h3>
                        <span
                            class="text-xs font-bold text-on-surface-variant bg-surface-container-high px-3 py-1 rounded-sm">40
                            Câu hỏi</span>
                    </div>

                    {{-- Grid 5 cột cho 50 câu (mỗi cột 10 câu) rất gọn gàng trên màn hình lớn --}}
                    <div
                        class="p-8 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-x-8 gap-y-4">
                        @for ($i = 1; $i <= 40; $i++)
                            <div
                                class="flex items-center justify-between p-2 rounded-sm hover:bg-slate-50 transition-colors border border-transparent hover:border-slate-100">
                                <span class="text-sm font-bold text-on-surface-variant w-10">
                                    {{ str_pad($i, 2, '0', STR_PAD_LEFT) }}.
                                </span>
                                <div class="flex gap-2.5">
                                    @foreach (['A', 'B', 'C', 'D'] as $option)
                                        <label class="cursor-pointer relative">
                                            <input type="radio" name="answers[{{ $i }}]"
                                                value="{{ $option }}" class="peer sr-only" required
                                                {{ isset($existingAnswers[$i]) && $existingAnswers[$i] == $option ? 'checked' : '' }}>
                                            <div
                                                class="omr-bubble w-6 h-6 text-xs font-bold text-slate-400 peer-checked:bg-secondary peer-checked:border-secondary peer-checked:text-white transition-all hover:border-secondary">
                                                {{ $option }}
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endfor
                    </div>

                    {{-- Thanh công cụ lưu (Sticky ở đáy màn hình) --}}
                    <div
                        class="p-6 bg-slate-50 border-t border-slate-200 flex justify-end gap-3 sticky bottom-0 z-10 shadow-[0_-10px_15px_-3px_rgba(0,0,0,0.05)]">
                        <a href="{{ route('exams.show', $exam_code->exam_id) }}"
                            class="px-6 py-2.5 font-bold text-slate-600 hover:bg-slate-200 rounded-sm transition-all border border-slate-300">
                            Hủy bỏ
                        </a>
                        <button type="submit"
                            class="px-8 py-2.5 bg-primary text-white font-bold rounded-sm shadow-md hover:bg-primary/90 hover:scale-[1.02] transition-all flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">save</span> Lưu Đáp Án
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnScan = document.getElementById('btn_ai_scan');
            const fileInput = document.getElementById('ai_scan_input');
            const form = document.querySelector('form');

            // 1. Khi bấm nút thì mở hộp thoại chọn file
            btnScan.addEventListener('click', () => fileInput.click());

            // 2. Gửi ảnh sang Laravel bằng AJAX
            fileInput.addEventListener('change', async function() {
                if (!this.files[0]) return;

                const formData = new FormData();
                formData.append('image', this.files[0]);
                formData.append('_token', '{{ csrf_token() }}');

                const originalText = btnScan.innerHTML;
                btnScan.innerHTML =
                    '<span class="material-symbols-outlined text-lg animate-spin">sync</span> Đang quét...';
                btnScan.disabled = true;
                btnScan.classList.add('opacity-70');

                try {
                    const response = await fetch('{{ route('answer-keys.scan-ai') }}', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.status === 'success') {
                        const answers = result.answers;
                        let successCount = 0;

                        document.querySelectorAll('input[type="radio"]').forEach(radio => radio
                            .checked = false);

                        for (const [qNum, ans] of Object.entries(answers)) {
                            if (['A', 'B', 'C', 'D'].includes(ans)) {
                                const radio = document.querySelector(
                                    `input[name="answers[${qNum}]"][value="${ans}"]`);
                                if (radio) {
                                    radio.checked = true;
                                    successCount++;
                                }
                            }
                        }

                        // Gọi TOAST GLOABAL TỪ LAYOUT
                        if (successCount === 40) {
                            showToast(`✅ XUẤT SẮC! AI đã điền đủ 40/40 đáp án.`, 'success');
                        } else {
                            highlightMissingAnswers();
                            showToast(
                                `⚠️ AI chỉ đọc được ${successCount}/40 câu. Hãy điền các câu bị viền ĐỎ.`,
                                'error');
                        }

                    } else {
                        showToast('❌ Lỗi AI: ' + result.message, 'error');
                    }
                } catch (error) {
                    showToast('❌ Lỗi kết nối đến máy chủ. Vui lòng thử lại.', 'error');
                } finally {
                    btnScan.innerHTML = originalText;
                    btnScan.disabled = false;
                    btnScan.classList.remove('opacity-70');
                    fileInput.value = '';
                }
            });

            // Hàm bôi đỏ các câu bị thiếu
            function highlightMissingAnswers() {
                document.querySelectorAll('.missing-answer-box').forEach(box => {
                    box.classList.remove('border-error', 'border', 'bg-error/5', 'missing-answer-box');
                });

                let missingCount = 0;
                for (let i = 1; i <= 40; i++) {
                    const checkedRadio = document.querySelector(`input[name="answers[${i}]"]:checked`);
                    if (!checkedRadio) {
                        const containerBox = document.querySelector(`input[name="answers[${i}]"]`).closest(
                            'div.flex.items-center.justify-between');
                        if (containerBox) {
                            containerBox.classList.add('border-error', 'border', 'bg-error/5',
                            'missing-answer-box');
                            missingCount++;
                        }
                    }
                }
                return missingCount;
            }

            // Bắt lỗi khi Submit
            form.addEventListener('submit', function(e) {
                const missing = highlightMissingAnswers();
                if (missing > 0) {
                    e.preventDefault();
                    showToast(`Còn thiếu ${missing} câu chưa điền đáp án (đã bôi đỏ)!`, 'error');
                    const firstError = document.querySelector('.missing-answer-box');
                    if (firstError) firstError.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
            });

            // Tắt viền đỏ khi click chọn
            document.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    const containerBox = this.closest('.missing-answer-box');
                    if (containerBox) {
                        containerBox.classList.remove('border-error', 'border', 'bg-error/5',
                            'missing-answer-box');
                    }
                });
            });
        });
    </script>
@endpush

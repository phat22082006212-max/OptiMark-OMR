@extends('layouts.app')

@section('header_title', 'Tải lên & Chấm bài')

@section('content')
    <div class="w-full space-y-8">

        <section class="bg-surface-container-lowest rounded-sm p-6 shadow-sm border border-slate-100">
            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                <div class="w-10 h-10 bg-primary-container/10 text-primary rounded-sm flex items-center justify-center">
                    <span class="material-symbols-outlined">upload_file</span>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-primary tracking-tight leading-none">Thêm bài làm</h2>
                    <p class="text-xs text-on-surface-variant mt-1">Tải ảnh OMR lên hệ thống</p>
                </div>
            </div>

            <form action="{{ route('grading.upload') }}" method="POST" enctype="multipart/form-data"
                class="flex flex-col gap-6">
                @csrf

                {{-- Chia 2 cột cho Form để tối ưu không gian chiều ngang --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">

                    {{-- Bước 1: Chọn thông tin --}}
                    <div class="space-y-4 bg-slate-50 p-6 rounded-sm border border-slate-200/60 h-full">
                        <h4 class="text-sm font-bold text-primary flex items-center gap-2">
                            <span
                                class="bg-primary text-white w-5 h-5 rounded-full inline-flex items-center justify-center text-[10px]">1</span>
                            Chọn thông tin bài chấm
                        </h4>

                        <div class="space-y-4 mt-4">
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Kỳ thi
                                    <span class="text-error">*</span></label>
                                <select name="exam_id" id="exam_select"
                                    class="w-full bg-white border-slate-200 rounded-sm px-4 py-2.5 text-sm font-medium focus:ring-1 focus:ring-primary focus:border-primary transition-all"
                                    required>
                                    <option value="">-- Chọn Kỳ thi --</option>
                                    @foreach ($exams as $exam)
                                        <option value="{{ $exam->id }}"
                                            data-codes="{{ json_encode($exam->examCodes) }}">
                                            {{ $exam->subject }} ({{ $exam->subject_code }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('exam_id')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Mã đề
                                    <span class="text-error">*</span></label>
                                <select name="exam_code_id" id="exam_code_select"
                                    class="w-full bg-slate-100 border-slate-200 rounded-sm px-4 py-2.5 text-sm font-medium focus:ring-1 focus:ring-primary focus:border-primary transition-all disabled:opacity-60"
                                    required disabled>
                                    <option value="">-- Chọn Mã đề --</option>
                                </select>
                                @error('exam_code_id')
                                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Bước 2: Kéo thả ảnh --}}
                    <div class="space-y-4">
                        <h4 class="text-sm font-bold text-primary flex items-center gap-2">
                            <span
                                class="bg-primary text-white w-5 h-5 rounded-full inline-flex items-center justify-center text-[10px]">2</span>
                            Chọn ảnh bài làm
                        </h4>

                        <div
                            class="w-full p-6 border-2 border-dashed border-slate-300 bg-slate-50/50 rounded-sm hover:border-primary/50 hover:bg-primary/5 transition-all relative text-center group">
                            <div
                                class="w-14 h-14 bg-white shadow-sm rounded-full flex items-center justify-center mx-auto mb-3 text-primary group-hover:scale-110 transition-transform">
                                <span class="material-symbols-outlined text-2xl">add_photo_alternate</span>
                            </div>
                            <p class="text-xs font-bold text-slate-700 mb-1">Kéo thả hoặc click để chọn ảnh</p>
                            <p class="text-[10px] text-on-surface-variant">Hỗ trợ JPG, PNG, JPEG (Tối đa 50MB)</p>

                            <input type="file" name="images[]" multiple accept="image/jpeg, image/png, image/jpg"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required id="file_input">

                            <p id="file_count_display"
                                class="mt-4 text-xs font-bold text-secondary hidden bg-secondary/10 py-1.5 rounded-sm border border-secondary/20">
                                Đã chọn 0 file</p>

                            {{-- Vùng hiển thị ảnh Preview trước khi upload --}}
                            <div id="image_preview_container"
                                class="mt-4 grid grid-cols-4 sm:grid-cols-5 gap-2 max-h-32 overflow-y-auto hidden p-2 bg-white border border-slate-200 rounded-sm shadow-inner">
                            </div>
                        </div>
                        @error('images')
                            <p class="text-error text-xs mt-1">{{ $message }}</p>
                        @enderror
                        @error('images.*')
                            <p class="text-error text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Nút Submit form --}}
                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                        class="px-8 py-3 bg-secondary text-white font-bold rounded-sm hover:scale-[1.02] transition-all shadow-md flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-sm">save_alt</span> Tải lên & Lưu vào hệ thống
                    </button>
                </div>
            </form>
        </section>

        {{-- ========================================== --}}
        {{-- PHẦN DƯỚI: DANH SÁCH BÀI TẬP (FULL WIDTH)  --}}
        {{-- ========================================== --}}
        <section class="space-y-4">
            <div
                class="bg-surface-container-lowest p-5 rounded-sm shadow-sm border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h4 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary">list_alt</span> Danh sách bài làm chờ chấm
                    </h4>
                    <p class="text-xs text-on-surface-variant mt-1">Hệ thống AI sẽ quét tự động các bài trạng thái "Chờ xử
                        lý"</p>
                </div>

                <form action="{{ route('grading.process') ?? '#' }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="px-6 py-2.5 bg-gradient-to-r from-primary to-secondary text-white font-bold rounded-sm hover:opacity-95 hover:scale-[1.02] transition-all flex items-center gap-2 shadow-md shadow-primary/30 whitespace-nowrap">
                        <span class="material-symbols-outlined text-lg"
                            style="font-variation-settings: 'FILL' 1;">smart_toy</span>
                        Bắt đầu chấm AI
                    </button>
                </form>
            </div>

            <div class="bg-surface-container-lowest rounded-sm shadow-sm overflow-hidden border border-slate-100">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200/60">
                            <th class="px-6 py-4 text-[7.7px] font-bold uppercase tracking-widest text-on-surface-variant">
                                Tên Tệp</th>
                            <th class="px-6 py-4 text-[7.7px] font-bold uppercase tracking-widest text-on-surface-variant">
                                Thông tin thi</th>
                            <th class="px-6 py-4 text-[7.7px] font-bold uppercase tracking-widest text-on-surface-variant">
                                Thời gian</th>
                            <th class="px-6 py-4 text-[7.7px] font-bold uppercase tracking-widest text-on-surface-variant">
                                Trạng thái</th>
                            <th
                                class="px-6 py-4 text-[7.7px] font-bold uppercase tracking-widest text-on-surface-variant text-right">
                                Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($submissions as $sub)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-sm bg-slate-100 flex items-center justify-center text-slate-500">
                                            <span class="material-symbols-outlined text-lg">image</span>
                                        </div>
                                        <span class="font-bold text-slate-800 text-xs truncate max-w-[200px] block"
                                            title="{{ basename($sub->image_path) }}">
                                            {{ basename($sub->image_path) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-xs font-bold text-primary">{{ $sub->exam->subject_code ?? 'N/A' }}</p>
                                    <p class="text-[10px] text-on-surface-variant mt-0.5">Mã đề: <span
                                            class="font-bold">{{ $sub->examCode->code ?? 'N/A' }}</span></p>
                                </td>
                                <td class="px-6 py-4 text-xs text-on-surface-variant">
                                    {{ $sub->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    @if ($sub->status === 'pending')
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wider">
                                            <span class="material-symbols-outlined text-xs">schedule</span> Chờ xử lý
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold uppercase tracking-wider">
                                            <span class="material-symbols-outlined text-xs"
                                                style="font-variation-settings: 'FILL' 1;">check_circle</span> Hoàn thành
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    {{-- ĐÃ XÓA OPACITY-0 (Luôn hiển thị icon) --}}
                                    <div class="flex justify-end gap-1">
                                        <button type="button"
                                            onclick="openPreviewModal('{{ asset('storage/' . ($sub->result_image_path ?? $sub->image_path)) }}')"
                                            class="p-1.5 bg-white border border-slate-200 text-slate-400 hover:text-primary hover:border-primary/30 hover:bg-primary/5 rounded-sm transition-colors shadow-sm"
                                            title="Xem ảnh">
                                            <span class="material-symbols-outlined text-base">visibility</span>
                                        </button>

                                        <button type="button"
                                            class="p-1.5 bg-white border border-slate-200 text-slate-400 hover:text-error hover:border-error/30 hover:bg-error/5 rounded-sm transition-colors shadow-sm"
                                            title="Xóa bài">
                                            <span class="material-symbols-outlined text-base">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="inline-flex flex-col items-center justify-center text-slate-400">
                                        <span class="material-symbols-outlined text-5xl mb-3 opacity-50">inbox</span>
                                        <p class="text-sm font-medium">Chưa có bài nộp nào</p>
                                        <p class="text-xs mt-1">Sử dụng form bên trên để tải ảnh bài làm lên hệ thống</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div id="previewModal"
        class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-sm shadow-2xl max-w-6xl w-full max-h-[90vh] flex flex-col overflow-hidden transform scale-95 transition-transform"
            id="previewModalContent">

            <div class="flex justify-between items-center p-4 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-secondary">image</span> Đối soát bài làm
                </h3>

                {{-- Công cụ Zoom cho ảnh Full --}}
                <div class="flex items-center gap-1 bg-slate-200/60 p-1 rounded-sm" id="zoomControls">
                    <button type="button" onclick="zoomOut()"
                        class="w-8 h-8 flex items-center justify-center rounded-sm bg-white hover:text-primary transition-all"><span
                            class="material-symbols-outlined text-sm">zoom_out</span></button>
                    <button type="button" onclick="resetZoom()" id="zoomPercentText"
                        class="px-3 h-8 font-bold text-xs bg-white transition-all">100%</button>
                    <button type="button" onclick="zoomIn()"
                        class="w-8 h-8 flex items-center justify-center rounded-sm bg-white hover:text-primary transition-all"><span
                            class="material-symbols-outlined text-sm">zoom_in</span></button>
                </div>

                <button type="button" onclick="closePreviewModal()"
                    class="w-8 h-8 flex items-center justify-center rounded-sm bg-white border border-slate-200 text-slate-500 hover:text-error hover:bg-red-50 transition-colors ml-4">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>

            <div class="p-6 flex-1 overflow-auto bg-slate-200/50 flex flex-col gap-6">
                {{-- Khu vực hiển thị ảnh (Thay đổi linh hoạt dựa trên dữ liệu) --}}
                <div id="dynamicImageContainer" class="w-full">
                    <!-- Ảnh sẽ được JS bơm vào đây -->
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const examSelect = document.getElementById('exam_select');
            const examCodeSelect = document.getElementById('exam_code_select');
            const fileInput = document.getElementById('file_input');
            const fileCountDisplay = document.getElementById('file_count_display');
            const previewContainer = document.getElementById('image_preview_container');

            // 1. Logic lọc mã đề
            examSelect.addEventListener('change', function() {
                examCodeSelect.innerHTML = '<option value="">-- Chọn Mã đề --</option>';
                if (this.value) {
                    const selectedOption = this.options[this.selectedIndex];
                    const codes = JSON.parse(selectedOption.getAttribute('data-codes'));
                    if (codes.length > 0) {
                        examCodeSelect.disabled = false;
                        examCodeSelect.classList.remove('bg-slate-100');
                        examCodeSelect.classList.add('bg-white');
                        codes.forEach(code => {
                            const option = document.createElement('option');
                            option.value = code.id;
                            option.textContent = code.code;
                            examCodeSelect.appendChild(option);
                        });
                    } else {
                        examCodeSelect.disabled = true;
                        examCodeSelect.classList.add('bg-slate-100');
                    }
                } else {
                    examCodeSelect.disabled = true;
                    examCodeSelect.classList.add('bg-slate-100');
                }
            });

            // 2. Logic hiển thị ảnh Thu nhỏ
            fileInput.addEventListener('change', function() {
                previewContainer.innerHTML = ''; // Xóa ảnh cũ

                if (this.files.length > 0) {
                    fileCountDisplay.innerHTML =
                        `<span class="material-symbols-outlined text-sm align-middle mr-1">task</span> Đã chọn ${this.files.length} file ảnh`;
                    fileCountDisplay.classList.remove('hidden');
                    previewContainer.classList.remove('hidden');

                    Array.from(this.files).forEach(file => {
                        if (file.type.match('image.*')) {
                            const imgUrl = URL.createObjectURL(file);
                            const div = document.createElement('div');
                            div.className =
                                "relative aspect-[3/4] bg-slate-100 rounded-sm overflow-hidden border border-slate-200 group";
                            div.innerHTML = `
                                <img src="${imgUrl}" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-end">
                                    <div class="w-full text-white text-[7.7px] truncate px-1 py-1 text-center bg-black/60">${file.name}</div>
                                </div>
                            `;
                            previewContainer.appendChild(div);
                        }
                    });
                } else {
                    fileCountDisplay.classList.add('hidden');
                    previewContainer.classList.add('hidden');
                }
            });
        });

        let currentZoom = 100;
        const zoomStep = 20;

        function applyZoom() {
            const img = document.getElementById('previewFullImg');
            if (img) {
                img.style.width = currentZoom + '%';
                document.getElementById('zoomPercentText').innerText = currentZoom + '%';
            }
        }

        // Gán các hàm Zoom vào window để gọi từ HTML nội tuyến
        window.zoomIn = function() {
            currentZoom += zoomStep;
            applyZoom();
        }
        window.zoomOut = function() {
            if (currentZoom > 40) {
                currentZoom -= zoomStep;
                applyZoom();
            }
        }
        window.resetZoom = function() {
            currentZoom = 100;
            applyZoom();
        }

        window.openPreviewModal = function(basePath) {
            const container = document.getElementById('dynamicImageContainer');
            const zoomControls = document.getElementById('zoomControls');

            // Nếu ảnh gốc (chưa chấm AI, đuôi .jpg, .png...)
            if (basePath.match(/\.(jpeg|jpg|gif|png)$/i)) {
                zoomControls.style.display = 'flex';
                container.innerHTML = `
                        <div class="flex justify-center w-full overflow-auto max-h-[70vh]">
                            <img id="previewFullImg" src="${basePath}" class="shadow-md border border-slate-300 rounded-sm" style="width: 100%; transition: width 0.2s;">
                        </div>
                    `;
            }
            // Nếu đã chấm AI (Dạng Prefix)
            else {
                zoomControls.style.display = 'none'; // Tắt zoom chung (chỉ hover zoom 4 cột)
                container.innerHTML = `
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            <!-- Cột Trái: Ảnh Gốc -->
                            <div class="lg:col-span-1 bg-white p-2 rounded-sm shadow-sm border border-slate-200 h-fit max-h-[75vh] overflow-auto">
                                <p class="text-xs font-bold text-center mb-2 text-slate-500 uppercase tracking-widest">Ảnh Tổng Thể</p>
                                <img src="${basePath}_full.jpg" class="w-full object-contain">
                            </div>

                            <!-- Cột Phải: 4 Cột đáp án ghép lưới -->
                            <div class="lg:col-span-2 bg-white p-4 rounded-sm shadow-sm border border-slate-200">
                                <p class="text-xs font-bold text-center mb-4 text-slate-500 uppercase tracking-widest">Chi Tiết Điểm Chấm AI</p>
                                <div class="grid grid-cols-4 gap-2">
                                    <img src="${basePath}_col0.jpg" class="w-full h-auto object-contain border border-slate-100 hover:scale-[1.5] hover:z-50 transition-transform origin-top">
                                    <img src="${basePath}_col1.jpg" class="w-full h-auto object-contain border border-slate-100 hover:scale-[1.5] hover:z-50 transition-transform origin-top">
                                    <img src="${basePath}_col2.jpg" class="w-full h-auto object-contain border border-slate-100 hover:scale-[1.5] hover:z-50 transition-transform origin-top">
                                    <img src="${basePath}_col3.jpg" class="w-full h-auto object-contain border border-slate-100 hover:scale-[1.5] hover:z-50 transition-transform origin-top">
                                </div>
                                <p class="text-[10px] text-center text-slate-400 mt-4 italic">* Rê chuột vào từng cột để phóng to</p>
                            </div>
                        </div>
                    `;
            }

            const modal = document.getElementById('previewModal');
            const modalContent = document.getElementById('previewModalContent');
            resetZoom();

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                modalContent.classList.remove('scale-95');
                modalContent.classList.add('scale-100');
            }, 10);
        }

        window.closePreviewModal = function() {
            const modal = document.getElementById('previewModal');
            const modalContent = document.getElementById('previewModalContent');
            modalContent.classList.remove('scale-100');
            modalContent.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.getElementById('dynamicImageContainer').innerHTML = '';
            }, 150);
        }
    </script>
@endpush

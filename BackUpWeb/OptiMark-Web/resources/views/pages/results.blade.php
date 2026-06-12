@extends('layouts.app')

@section('header_title', 'Kết quả & Báo cáo')

@section('content')
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
        <div class="bg-surface-container-lowest p-6 rounded-sm shadow-sm hover:shadow-md transition-shadow group">
            <div class="flex justify-between items-start mb-4">
                <div
                    class="p-2 rounded-sm bg-secondary-container/30 text-secondary transition-colors group-hover:bg-secondary group-hover:text-white">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">analytics</span>
                </div>
                <span class="text-[7.7px] font-bold text-on-surface-variant tracking-widest uppercase">Thống kê</span>
            </div>
            <p class="text-on-surface-variant text-sm font-medium mb-1">Điểm Trung Bình</p>
            <div class="flex items-baseline gap-2">
                <h3 class="text-3xl font-headline font-extrabold text-primary">
                    {{ number_format($averageScore, 2) }}</h3>
            </div>
        </div>
        <div class="bg-surface-container-lowest p-6 rounded-sm shadow-sm hover:shadow-md transition-shadow group">
            <div class="flex justify-between items-start mb-4">
                <div
                    class="p-2 rounded-sm bg-emerald-100 text-emerald-600 transition-colors group-hover:bg-emerald-600 group-hover:text-white">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">verified</span>
                </div>
                <span class="text-[7.7px] font-bold text-on-surface-variant tracking-widest uppercase">Chất Lượng</span>
            </div>
            <p class="text-on-surface-variant text-sm font-medium mb-1">Tổng điểm A+ (>= 9.0)</p>
            <div class="flex items-baseline gap-2">
                <h3 class="text-3xl font-headline font-extrabold text-primary">{{ $totalAPlus }}</h3>
                <span class="text-xs font-bold text-on-surface-variant">/ {{ $totalStudents }} SV</span>
            </div>
        </div>
        <div class="bg-surface-container-lowest p-6 rounded-sm shadow-sm hover:shadow-md transition-shadow group">
            <div class="flex justify-between items-start mb-4">
                <div
                    class="p-2 rounded-sm bg-error-container/30 text-error transition-colors group-hover:bg-error group-hover:text-white">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">warning</span>
                </div>
                <span class="text-[7.7px] font-bold text-on-surface-variant tracking-widest uppercase">Cảnh Báo</span>
            </div>
            <p class="text-on-surface-variant text-sm font-medium mb-1">Số bài trượt (< 4.0)</p>
                    <div class="flex items-baseline gap-2">
                        <h3 class="text-3xl font-headline font-extrabold text-error">
                            {{ $totalFailed }}</h3>
                        <span class="text-xs font-bold text-on-surface-variant">sinh viên</span>
                    </div>
        </div>
        <div class="bg-primary p-6 rounded-sm shadow-lg relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 opacity-10 transition-transform group-hover:scale-110">
                <span class="material-symbols-outlined text-9xl text-white">psychology</span>
            </div>
            <div class="flex justify-between items-start mb-4 relative z-10">
                <div class="p-2 rounded-sm bg-white/20 text-white">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">bolt</span>
                </div>
                <span class="text-[7.7px] font-bold text-white/60 tracking-widest uppercase">OptiMark AI</span>
            </div>
            <p class="text-white/80 text-sm font-medium mb-1 relative z-10">Độ chính xác AI</p>
            <div class="flex items-baseline gap-2 relative z-10">
                <h3 class="text-3xl font-headline font-extrabold text-white">{{ $aiAccuracy }}%</h3>
            </div>
        </div>
    </section>

    <section class="bg-surface-container-lowest rounded-sm shadow-sm overflow-hidden border border-slate-100">
        <div
            class="px-8 py-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/50">
            <div>
                <h2 class="text-xl font-headline font-bold text-primary mb-1">Bảng Điểm Chi Tiết</h2>
                <p class="text-sm text-on-surface-variant">Hệ thống đã ghi nhận {{ $totalStudents }} bài thi.</p>
            </div>

            <form method="GET" action="{{ route('results.index') }}" class="flex items-center gap-3">
                <select name="exam_id"
                    class="bg-white text-slate-700 text-sm font-semibold rounded-sm border-slate-200 focus:ring-primary focus:border-primary transition-all"
                    onchange="this.form.submit()">
                    <option value="">-- Tất cả môn thi --</option>
                    @foreach ($exams as $exam)
                        <option value="{{ $exam->id }}" {{ request('exam_id') == $exam->id ? 'selected' : '' }}>
                            {{ $exam->subject }} ({{ $exam->subject_code }})
                        </option>
                    @endforeach
                </select>
                <button type="button"
                    class="flex items-center gap-2 px-6 py-2 bg-emerald-600 text-white text-sm font-bold rounded-sm hover:opacity-90 active:scale-95 transition-all shadow-md shadow-emerald-600/20 whitespace-nowrap">
                    <span class="material-symbols-outlined text-sm">download</span> Xuất Excel
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100/80 sticky top-0 backdrop-blur-md border-b border-slate-200">
                        <th class="px-8 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest">STT</th>
                        <th class="px-4 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest">MSSV</th>
                        <th class="px-4 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest">Họ và lót</th>
                        <th class="px-4 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest">Tên</th>
                        <th class="px-4 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest">Môn thi</th>
                        <th class="px-4 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest text-center">
                            Đ.Thi (AI)</th>
                        <th class="px-4 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest text-center">Mã
                            Đề</th>
                        <th class="px-8 py-4 text-[7.7px] font-bold text-slate-500 uppercase tracking-widest text-right">
                            Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($results as $index => $result)
                        <tr class="hover:bg-slate-50 transition-colors group">
                            <td class="px-8 py-4 text-sm font-medium text-slate-400">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-4 text-sm font-bold text-primary">
                                {{ $result->student->student_code ?? 'N/A' }}</td>
                            <td class="px-4 py-4 text-sm text-slate-600">
                                {{ $result->student->last_name ?? '...' }}</td>
                            <td class="px-4 py-4 text-sm font-bold text-slate-900">
                                {{ $result->student->first_name ?? '...' }}
                            </td>
                            <td class="px-4 py-4 text-sm text-slate-500">
                                {{ $result->exam->subject_code ?? 'N/A' }}</td>

                            <td class="px-4 py-4 text-center">
                                @if ($result->score >= 9.0)
                                    <span
                                        class="inline-block px-3 py-1 bg-emerald-100 text-emerald-800 rounded-sm text-xs font-bold">{{ number_format($result->score, 1) }}</span>
                                @elseif($result->score < 4.0)
                                    <span
                                        class="inline-block px-3 py-1 bg-error-container text-error rounded-sm text-xs font-bold">{{ number_format($result->score, 1) }}</span>
                                @else
                                    <span
                                        class="inline-block px-3 py-1 bg-secondary-container text-secondary rounded-sm text-xs font-bold">{{ number_format($result->score, 1) }}</span>
                                @endif
                            </td>

                            <td class="px-4 py-4 text-sm text-center font-mono font-bold text-slate-600">
                                {{ $result->examCode->code ?? 'N/A' }}</td>

                            <td class="px-8 py-4 text-right">
                                <div class="flex justify-end gap-1">
                                    <button type="button"
                                        onclick="openPreviewModal('{{ asset('storage/' . ($result->result_image_path ?? $result->image_path)) }}')"
                                        class="p-1.5 bg-white border border-slate-200 text-slate-400 hover:text-primary hover:border-primary/30 hover:bg-primary/5 rounded-sm transition-colors shadow-sm"
                                        title="Xem bài làm">
                                        <span class="material-symbols-outlined text-base">visibility</span>
                                    </button>
                                    <button type="button"
                                        onclick="openEditModal({{ $result->id }}, '{{ $result->student->student_code ?? '' }}', '{{ $result->student->last_name ?? '' }}', '{{ $result->student->first_name ?? '' }}', '{{ $result->student->class_name ?? '' }}', '{{ $result->exam_code_id }}', {{ json_encode($result->exam->examCodes) }}, '{{ $result->exam->subject }}', '{{ $result->exam->exam_date ? date('d/m/Y', strtotime($result->exam->exam_date)) : '' }}', '{{ $result->exam->room ?? '' }}')"
                                        class="p-1.5 bg-white border border-slate-200 text-slate-400 hover:text-secondary hover:border-secondary/30 hover:bg-secondary/5 rounded-sm transition-colors shadow-sm"
                                        title="Chỉnh sửa thông tin">
                                        <span class="material-symbols-outlined text-base">edit_note</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-8 py-16 text-center">
                                <div class="inline-flex flex-col items-center justify-center text-slate-400">
                                    <span class="material-symbols-outlined text-5xl mb-3 opacity-50">data_array</span>
                                    <p class="text-sm font-medium">Chưa có dữ liệu bài thi</p>
                                    <p class="text-xs mt-1">Vui lòng tải ảnh lên và chấm AI để hiển thị kết quả.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- MODAL CHỈNH SỬA THÔNG TIN BÀI THI (TOP INFO) --}}
    <div id="editModal"
        class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-sm shadow-2xl max-w-3xl w-full flex flex-col overflow-hidden transform scale-95 transition-transform"
            id="editModalContent">
            <div class="flex justify-between items-center p-5 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-secondary">manage_accounts</span> Chỉnh sửa thông tin bài
                    thi
                </h3>
                <button type="button" onclick="closeEditModal()"
                    class="w-8 h-8 flex items-center justify-center rounded-sm bg-white border border-slate-200 text-slate-500 hover:text-error hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>

            <form id="editForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="p-6 overflow-y-auto max-h-[70vh] space-y-6">

                    {{-- Khu vực thông tin Thí sinh --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
                            <span class="material-symbols-outlined text-sm text-secondary">person</span>
                            <h4 class="text-sm font-bold text-slate-800">Thông tin thí sinh</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2 flex gap-4">
                                <div class="w-1/2">
                                    <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Họ
                                        và lót</label>
                                    <input type="text" name="last_name" id="edit_last_name"
                                        class="w-full bg-surface border-none rounded-sm px-4 py-2.5 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                        placeholder="Nguyễn Văn" required>
                                </div>
                                <div class="w-1/2">
                                    <label
                                        class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Tên</label>
                                    <input type="text" name="first_name" id="edit_first_name"
                                        class="w-full bg-surface border-none rounded-sm px-4 py-2.5 text-sm font-medium focus:ring-2 focus:ring-primary-container"
                                        placeholder="A" required>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Ngày
                                    sinh</label>
                                <input type="text"
                                    class="w-full bg-slate-50 border-none rounded-sm px-4 py-2.5 text-sm font-medium text-slate-400 placeholder-slate-300"
                                    placeholder="DD/MM/YYYY" readonly title="Dữ liệu hiển thị (Chưa hỗ trợ lưu DB)">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">MSSV
                                    <span class="text-error">*</span></label>
                                <input type="text" name="student_code" id="edit_student_code"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-2.5 text-sm font-bold text-primary focus:ring-2 focus:ring-primary-container"
                                    required>
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Mã
                                    Lớp</label>
                                <input type="text" name="class_name" id="edit_class_name"
                                    class="w-full bg-surface border-none rounded-sm px-4 py-2.5 text-sm font-medium focus:ring-2 focus:ring-primary-container">
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Số thứ
                                    tự</label>
                                <input type="text"
                                    class="w-full bg-slate-50 border-none rounded-sm px-4 py-2.5 text-sm font-medium text-slate-400 placeholder-slate-300"
                                    placeholder="01" readonly title="Dữ liệu hiển thị (Chưa hỗ trợ lưu DB)">
                            </div>
                        </div>
                    </div>

                    {{-- Khu vực thông tin Học phần --}}
                    <div class="space-y-4 pt-2">
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
                            <span class="material-symbols-outlined text-sm text-secondary">library_books</span>
                            <h4 class="text-sm font-bold text-slate-800">Thông tin học phần & Mã đề</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Học
                                    phần</label>
                                <input type="text" id="display_subject"
                                    class="w-full bg-slate-50 border border-slate-100 rounded-sm px-4 py-2.5 text-sm font-bold text-slate-500 cursor-not-allowed"
                                    readonly>
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Mã đề
                                    thi <span class="text-error">*</span></label>
                                <select name="exam_code_id" id="edit_exam_code_id"
                                    class="w-full bg-white border-slate-200 rounded-sm px-4 py-2.5 text-sm font-bold text-secondary focus:ring-1 focus:ring-primary focus:border-primary transition-all"
                                    required>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Ngày
                                    thi</label>
                                <input type="text" id="display_date"
                                    class="w-full bg-slate-50 border border-slate-100 rounded-sm px-4 py-2.5 text-sm font-medium text-slate-500 cursor-not-allowed"
                                    readonly>
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Phòng
                                    thi</label>
                                <input type="text" id="display_room"
                                    class="w-full bg-slate-50 border border-slate-100 rounded-sm px-4 py-2.5 text-sm font-medium text-slate-500 cursor-not-allowed"
                                    readonly>
                            </div>
                            <div>
                                <label class="block text-[7.7px] font-bold text-on-surface-variant uppercase mb-1">Cán bộ
                                    coi thi 1 & 2</label>
                                <input type="text"
                                    class="w-full bg-slate-50 border border-slate-100 rounded-sm px-4 py-2.5 text-sm font-medium text-slate-400 placeholder-slate-300"
                                    placeholder="..." readonly>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="p-5 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
                    <button type="button" onclick="closeEditModal()"
                        class="px-6 py-2 text-sm font-bold text-slate-600 hover:bg-slate-200 rounded-sm transition-all border border-slate-300">
                        Hủy
                    </button>
                    <button type="submit"
                        class="px-6 py-2 bg-primary text-white text-sm font-bold rounded-sm shadow-md hover:bg-primary/90 transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm">save</span> Cập nhật
                    </button>
                </div>
            </form>
        </div>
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
        function openEditModal(subId, studentCode, lastName, firstName, className, currentCodeId, examCodes, subject, date,
            room) {
            document.getElementById('editForm').action = `/dashboard/results/submissions/${subId}`;

            document.getElementById('edit_student_code').value = studentCode;
            document.getElementById('edit_last_name').value = lastName;
            document.getElementById('edit_first_name').value = firstName;
            document.getElementById('edit_class_name').value = className;

            document.getElementById('display_subject').value = subject;
            document.getElementById('display_date').value = date;
            document.getElementById('display_room').value = room;

            const selectCode = document.getElementById('edit_exam_code_id');
            selectCode.innerHTML = '';
            examCodes.forEach(code => {
                let option = document.createElement('option');
                option.value = code.id;
                option.textContent = code.code;
                if (code.id == currentCodeId) option.selected = true;
                selectCode.appendChild(option);
            });

            const modal = document.getElementById('editModal');
            const content = document.getElementById('editModalContent');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            const content = document.getElementById('editModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 150);
        }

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

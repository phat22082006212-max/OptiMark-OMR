@extends('layouts.app')

@section('page_title', 'Nhập đáp án')

@section('content')
    @php
        $exam = $examCode->exam;
        $questionCount = (int) $exam->question_count;
        $answeredCount = count($existingAnswers);
        $percent = $questionCount > 0 ? round(($answeredCount / $questionCount) * 100) : 0;

        $answerColumnCount = match (true) {
            $questionCount <= 20 => 1,
            $questionCount <= 40 => 2,
            $questionCount <= 60 => 3,
            $questionCount <= 80 => 4,
            default => 5,
        };

        $questionsPerColumn = 20;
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
                'url' => route('teacher.exams.index'),
            ],
            [
                'label' => $exam->subject_name,
                'url' => route('teacher.exams.show', $exam),
            ],
            [
                'label' => 'Mã đề ' . $examCode->code,
            ],
            [
                'label' => 'Nhập đáp án',
            ],
        ]" />

        <section class="app-card ui-reveal">
            <div class="px-4 py-3">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between ui-reveal">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ $exam->subject_code }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                Mã đề {{ $examCode->code }}
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                {{ $questionCount }} câu
                            </span>
                        </div>

                        <h1 class="truncate text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            Nhập đáp án đúng
                        </h1>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $exam->subject_name }} · {{ $exam->semester }} · {{ $exam->school_year }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <a href="{{ route('teacher.exams.show', $exam) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            <x-icon name="arrow_back" class="text-[15px]" />
                            Quay lại
                        </a>

                        <button type="button" id="btn-open-excel-import"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 dark:hover:bg-emerald-900">
                            <x-icon name="table" class="text-[15px]" />
                            Nhập Excel
                        </button>

                        <button type="button" id="btn-open-ai-scan"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-300 bg-sky-50 px-3 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-300 dark:hover:bg-sky-900">
                            <x-icon name="document_scanner" class="text-[15px]" />
                            Quét AI
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_300px] lg:[&>*]:self-start">
            <form method="POST" action="{{ route('teacher.exam-codes.answer-keys.update', $examCode) }}"
                class="app-card min-w-0 ui-reveal">
                @csrf
                @method('PUT')

                <div class="app-card-header ui-reveal">
                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <x-icon name="fact_check" class="text-[17px] text-sky-700 dark:text-sky-300" />
                                Bảng đáp án mã đề {{ $examCode->code }}
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                Chọn đúng một đáp án A/B/C/D cho mỗi câu hỏi.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="btn-clear-answers"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <x-icon name="backspace" class="text-[15px]" />
                                Xóa chọn
                            </button>

                            <button type="submit" class="app-btn-primary ui-hover-lift">
                                <x-icon name="save" class="text-[15px]" />
                                Lưu đáp án
                            </button>
                        </div>
                    </div>
                </div>

                <div class="app-card-body space-y-4 ui-reveal">
                    @if ($errors->any())
                        <div
                            class="rounded-lg border border-red-200 bg-red-50 p-3 text-[11px] text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                            <div class="mb-1 flex items-center gap-2 font-bold">
                                <x-icon name="error" class="text-[15px]" />
                                Dữ liệu chưa hợp lệ
                            </div>
                            <p>Vui lòng kiểm tra lại các câu chưa chọn hoặc đáp án không hợp lệ.</p>
                        </div>
                    @endif

                    <div>
                        <div class="mb-1 flex items-center justify-between text-[11px] font-semibold">
                            <span class="text-slate-500 dark:text-slate-400">Tiến độ nhập đáp án</span>
                            <span id="answer-progress-text" class="text-sky-700 dark:text-sky-300">
                                {{ $answeredCount }}/{{ $questionCount }}
                            </span>
                        </div>

                        <div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div id="answer-progress-bar" class="h-full rounded-full bg-sky-600 dark:bg-sky-400"
                                style="width: {{ $percent }}%">
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-lg border border-slate-200 bg-slate-50 p-2 dark:border-slate-800 dark:bg-slate-950">
                        <div class="answer-sheet-grid grid gap-2"
                            style="grid-template-columns: repeat({{ $answerColumnCount }}, minmax(0, 1fr));">

                            @for ($column = 0; $column < $answerColumnCount; $column++)
                                @php
                                    $startQuestion = $column * $questionsPerColumn + 1;
                                    $endQuestion = min(($column + 1) * $questionsPerColumn, $questionCount);
                                @endphp

                                <div class="ui-reveal-up min-w-0 overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-800 dark:bg-slate-900"
                                    style="transition-delay: {{ min($column * 70, 350) }}ms;">
                                    <div
                                        class="grid grid-cols-[26px_repeat(4,minmax(22px,1fr))] items-center border-b border-slate-300 bg-slate-100 px-1.5 py-1.5 text-center text-[10px] font-extrabold uppercase tracking-wide text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                        <div>Câu</div>
                                        <div>A</div>
                                        <div>B</div>
                                        <div>C</div>
                                        <div>D</div>
                                    </div>

                                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @for ($i = $startQuestion; $i <= $endQuestion; $i++)
                                            @php
                                                $oldValue = old("answers.$i", $existingAnswers[$i] ?? '');
                                            @endphp

                                            <div class="answer-row ui-row-reveal grid grid-cols-[26px_repeat(4,minmax(22px,1fr))] items-center px-1.5 py-[5px] hover:bg-sky-50/60 dark:hover:bg-sky-950/30"
                                                data-question="{{ $i }}"
                                                style="transition-delay: {{ min(($i - $startQuestion) * 18, 300) }}ms;">
                                                <div
                                                    class="text-center text-[10px] font-bold text-slate-700 dark:text-slate-200">
                                                    {{ $i }}
                                                </div>

                                                @foreach (['A', 'B', 'C', 'D'] as $option)
                                                    <label
                                                        class="answer-option answer-bubble mx-auto flex h-[18px] w-[18px] cursor-pointer items-center justify-center rounded-full border-[1.5px] text-[0px] transition sm:h-[20px] sm:w-[20px]"
                                                        title="Câu {{ $i }} - {{ $option }}">
                                                        <input type="radio" name="answers[{{ $i }}]"
                                                            value="{{ $option }}" class="sr-only answer-radio"
                                                            @checked($oldValue === $option)>

                                                        <span
                                                            class="answer-bubble-dot block h-[8px] w-[8px] rounded-full opacity-0 transition sm:h-[9px] sm:w-[9px]"></span>
                                                    </label>
                                                @endforeach

                                                <div class="answer-status hidden">
                                                    {{ $oldValue ? 'Đã chọn' : 'Chưa chọn' }}
                                                </div>
                                            </div>

                                            @error("answers.$i")
                                                <div class="px-2 pb-1 text-[10px] font-medium text-red-600 dark:text-red-400">
                                                    Câu {{ $i }}: {{ $message }}
                                                </div>
                                            @enderror
                                        @endfor
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 dark:border-slate-800 sm:flex-row sm:justify-end">
                        <a href="{{ route('teacher.exams.show', $exam) }}" class="app-btn-secondary ui-hover-lift">
                            Hủy
                        </a>

                        <button type="submit" class="app-btn-primary ui-hover-lift">
                            <x-icon name="save" class="text-[15px]" />
                            Lưu đáp án
                        </button>
                    </div>
                </div>
            </form>

            <aside class="flex min-w-0 self-start flex-col gap-4">
                <div id="ai-warning-card"
                    class="app-card hidden border-amber-300 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40 ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 id="ai-warning-title"
                            class="flex items-center gap-2 text-[14px] font-bold text-amber-800 dark:text-amber-200">
                            <x-icon name="report" class="text-[17px]" />
                            Cảnh báo sau khi quét AI
                        </h2>
                    </div>

                    <div class="app-card-body ui-reveal">
                        <div id="ai-warning-summary"
                            class="mb-2 rounded-lg border border-amber-300 bg-white/80 p-2 text-[11px] font-bold text-amber-800 dark:border-amber-800 dark:bg-slate-950/30 dark:text-amber-200">
                        </div>

                        <div id="ai-warning-list"
                            class="space-y-2 text-[11px] leading-5 text-amber-800 dark:text-amber-200">
                        </div>
                    </div>
                </div>

                <div class="app-card ui-reveal">
                    <div class="app-card-header ui-reveal">
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="lightbulb" class="text-[17px] text-amber-600 dark:text-amber-300" />
                            Hướng dẫn
                        </h2>
                    </div>

                    <div class="app-card-body space-y-3 text-[11px] leading-5 text-slate-600 dark:text-slate-300 ui-reveal">
                        <p>
                            Hệ thống chỉ hiển thị đúng số câu đã cấu hình trong kỳ thi:
                            <strong>{{ $questionCount }} câu</strong>.
                        </p>

                        <p>
                            Nút <strong>Quét AI</strong> cho phép upload ảnh phiếu đáp án mẫu để tự động fill đáp án.
                            Giảng viên vẫn cần kiểm tra lại trước khi lưu.
                        </p>

                        <p>
                            Nút <strong>Nhập Excel</strong> nhận 2 kiểu file (tự nhận diện): kiểu 2 cột
                            (số câu | đáp án) hoặc kiểu tự do chỉ 1 cột đáp án theo thứ tự hàng (hàng 1 là câu 1).
                            Bấm <strong>Tải file mẫu</strong> trong hộp thoại để có sẵn đúng định dạng.
                        </p>

                        <div
                            class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <div class="mb-1 flex items-center gap-2 font-bold">
                                <x-icon name="warning" class="text-[15px]" />
                                Lưu ý
                            </div>
                            <p>
                                Nếu AI phát hiện tô đôi hoặc bỏ trống, câu đó sẽ không được tự chọn đáp án.
                                Giảng viên cần kiểm tra và chọn thủ công.
                            </p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <div id="ai-scan-modal" class="fixed inset-0 z-[9997] hidden items-center justify-center bg-slate-900/50 px-4">
        <div
            class="w-full max-w-[460px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                <div>
                    <h3 class="text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        Quét AI phiếu đáp án
                    </h3>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        Upload ảnh phiếu đáp án mẫu của mã đề {{ $examCode->code }} để AI tự fill đáp án.
                    </p>
                </div>

                <button type="button" id="btn-close-ai-scan"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <x-icon name="close" class="text-[17px]" />
                </button>
            </div>

            <form id="ai-scan-form" class="p-4">
                <div>
                    <label
                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        Ảnh phiếu đáp án
                    </label>

                    <input id="ai-scan-image" name="image" type="file"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="app-input">
                </div>

                <div
                    class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    AI chỉ hỗ trợ tự fill các câu hợp lệ lên form. Các câu tô đôi hoặc bỏ trống sẽ được cảnh báo để kiểm
                    tra thủ công.
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" id="btn-cancel-ai-scan" class="app-btn-secondary ui-hover-lift">
                        Hủy
                    </button>

                    <button type="submit" id="btn-submit-ai-scan" class="app-btn-primary ui-hover-lift">
                        <x-icon name="auto_awesome" class="text-[15px]" />
                        Quét và điền
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="excel-import-modal" class="fixed inset-0 z-[9997] hidden items-center justify-center bg-slate-900/50 px-4">
        <div
            class="w-full max-w-[460px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                <div>
                    <h3 class="text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        Nhập đáp án từ Excel
                    </h3>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        Upload file Excel/CSV đáp án cho mã đề {{ $examCode->code }} để tự điền lên form.
                    </p>
                </div>

                <button type="button" id="btn-close-excel-import"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                    <x-icon name="close" class="text-[17px]" />
                </button>
            </div>

            <form id="excel-import-form" class="p-4">
                <div>
                    <label
                        class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        Tệp Excel / CSV
                    </label>

                    <input id="excel-import-file" name="file" type="file"
                        accept=".xlsx,.xls,.csv" class="app-input">
                </div>

                <div
                    class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-[11px] leading-5 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                    Hỗ trợ 2 kiểu, hệ thống tự nhận diện:
                    <div class="mt-1">• Kiểu 2 cột: cột 1 là số câu, cột 2 là đáp án (A/B/C/D).</div>
                    <div>• Kiểu tự do: chỉ 1 cột đáp án, thứ tự hàng = số câu (hàng 1 là câu 1).</div>
                    <div class="mt-1">Dòng tiêu đề và câu bỏ trống sẽ tự bỏ qua.</div>
                    <a href="{{ route('teacher.exam-codes.answer-keys.excel-template', $examCode) }}"
                        class="mt-2 inline-flex items-center gap-1 font-bold text-emerald-700 underline underline-offset-2 dark:text-emerald-300">
                        <x-icon name="download" class="text-[14px]" />
                        Tải file mẫu
                    </a>
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" id="btn-cancel-excel-import" class="app-btn-secondary ui-hover-lift">
                        Hủy
                    </button>

                    <button type="submit" id="btn-submit-excel-import" class="app-btn-primary ui-hover-lift">
                        <x-icon name="upload_file" class="text-[15px]" />
                        Nhập và điền
                    </button>
                </div>
            </form>
        </div>
    </div>

    <style>
        @keyframes aiWarningBlink {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.16);
                border-color: rgba(245, 158, 11, 0.55);
            }

            50% {
                box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.24);
                border-color: rgba(245, 158, 11, 1);
            }
        }

        .ai-warning-blink {
            animation: aiWarningBlink 1.1s ease-in-out infinite;
        }

        .answer-row.ai-row-warning {
            background: rgb(255 251 235);
            box-shadow: inset 0 0 0 1px rgb(251 191 36);
        }

        .dark .answer-row.ai-row-warning {
            background: rgba(120, 53, 15, 0.32);
            box-shadow: inset 0 0 0 1px rgb(146 64 14);
        }

        @media (max-width: 1535px) {
            .answer-sheet-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        @media (max-width: 760px) {
            .answer-sheet-grid {
                grid-template-columns: repeat(1, minmax(0, 1fr)) !important;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .ai-warning-blink {
                animation: none;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const questionCount = @json($questionCount);
            const progressText = document.getElementById('answer-progress-text');
            const progressBar = document.getElementById('answer-progress-bar');
            const clearButton = document.getElementById('btn-clear-answers');

            const aiModal = document.getElementById('ai-scan-modal');
            const btnOpenAiScan = document.getElementById('btn-open-ai-scan');
            const btnCloseAiScan = document.getElementById('btn-close-ai-scan');
            const btnCancelAiScan = document.getElementById('btn-cancel-ai-scan');
            const aiScanForm = document.getElementById('ai-scan-form');
            const aiScanImage = document.getElementById('ai-scan-image');
            const btnSubmitAiScan = document.getElementById('btn-submit-ai-scan');

            const aiWarningCard = document.getElementById('ai-warning-card');
            const aiWarningSummary = document.getElementById('ai-warning-summary');
            const aiWarningList = document.getElementById('ai-warning-list');

            function openAiScanModal() {
                if (!aiModal) return;
                aiModal.classList.remove('hidden');
                aiModal.classList.add('flex');
            }

            function closeAiScanModal() {
                if (!aiModal) return;
                aiModal.classList.add('hidden');
                aiModal.classList.remove('flex');

                if (aiScanForm) {
                    aiScanForm.reset();
                }
            }

            function clearAiWarnings() {
                if (aiWarningCard) {
                    aiWarningCard.classList.add('hidden');
                    aiWarningCard.classList.remove('ai-warning-blink');
                }

                if (aiWarningSummary) {
                    aiWarningSummary.innerHTML = '';
                }

                if (aiWarningList) {
                    aiWarningList.innerHTML = '';
                }

                document.querySelectorAll('.answer-row').forEach((row) => {
                    row.classList.remove('ai-row-warning');
                });
            }

            const warningLabelMap = {
                multiple: 'Tô đôi',
                blank: 'Bỏ trống',
                invalid: 'Sai định dạng',
                duplicate: 'Trùng câu',
                range: 'Ngoài phạm vi',
            };

            const warningTitleEl = document.getElementById('ai-warning-title');

            function renderAiWarnings(warnings, title = 'Cảnh báo sau khi quét AI') {
                if (!aiWarningCard || !aiWarningSummary || !aiWarningList) return;

                clearAiWarnings();

                if (!warnings || warnings.length === 0) {
                    return;
                }

                if (warningTitleEl) {
                    warningTitleEl.textContent = title;
                }

                aiWarningCard.classList.remove('hidden');
                aiWarningCard.classList.add('ai-warning-blink');

                setTimeout(() => {
                    aiWarningCard.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest',
                        inline: 'nearest',
                    });
                }, 150);

                const tally = {};
                warnings.forEach((item) => {
                    const label = warningLabelMap[item.type] || 'Khác';
                    tally[label] = (tally[label] || 0) + 1;
                });
                const tallyText = Object.entries(tally).map(([k, v]) => `${k}: ${v}`).join(' · ');

                aiWarningSummary.innerHTML = `
                    <div class="flex items-center justify-between gap-2">
                        <span>Tổng cảnh báo: ${warnings.length}</span>
                        <span class="rounded-lg bg-amber-100 px-2 py-0.5 text-[10px] dark:bg-amber-900/50">
                            ${tallyText}
                        </span>
                    </div>
                `;

                aiWarningList.innerHTML = warnings.map((item) => {
                    const typeLabel = warningLabelMap[item.type] || 'Cần kiểm tra';
                    const typeClass = (item.type === 'multiple' || item.type === 'invalid') ?
                        'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200' :
                        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200';

                    return `
                        <button type="button"
                            class="ai-warning-jump block w-full rounded-lg border p-2 text-left ${typeClass}"
                            data-question="${item.question}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold">Câu ${item.question} · ${typeLabel}</span>
                                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                            </div>
                            <div class="mt-1">${item.message || 'Cần kiểm tra lại câu này.'}</div>
                        </button>
                    `;
                }).join('');

                window.renderIcons?.();

                warnings.forEach((item) => {
                    const row = document.querySelector(`.answer-row[data-question="${item.question}"]`);

                    if (row) {
                        row.classList.add('ai-row-warning');
                    }
                });

                document.querySelectorAll('.ai-warning-jump').forEach((button) => {
                    button.addEventListener('click', () => {
                        const question = button.dataset.question;
                        const row = document.querySelector(
                            `.answer-row[data-question="${question}"]`);

                        if (row) {
                            row.scrollIntoView({
                                behavior: 'smooth',
                                block: 'center',
                                inline: 'center',
                            });
                        }
                    });
                });
            }

            function fillAnswersFromAi(answers, warnings = []) {
                const blockedQuestions = new Set(
                    warnings
                    .filter((item) => item.type === 'multiple' || item.type === 'blank')
                    .map((item) => String(item.question))
                );

                document.querySelectorAll('.answer-radio').forEach((radio) => {
                    radio.checked = false;
                });

                Object.entries(answers).forEach(([questionNumber, option]) => {
                    if (blockedQuestions.has(String(questionNumber))) {
                        return;
                    }

                    const normalizedOption = String(option).toUpperCase();
                    const radio = document.querySelector(
                        `.answer-radio[name="answers[${questionNumber}]"][value="${normalizedOption}"]`
                    );

                    if (radio) {
                        radio.checked = true;
                    }
                });

                refreshAnswerUI();
            }

            if (btnOpenAiScan) {
                btnOpenAiScan.addEventListener('click', openAiScanModal);
            }

            if (btnCloseAiScan) {
                btnCloseAiScan.addEventListener('click', closeAiScanModal);
            }

            if (btnCancelAiScan) {
                btnCancelAiScan.addEventListener('click', closeAiScanModal);
            }

            if (aiModal) {
                aiModal.addEventListener('click', (event) => {
                    if (event.target === aiModal) {
                        closeAiScanModal();
                    }
                });
            }

            if (aiScanForm) {
                aiScanForm.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    if (!aiScanImage || !aiScanImage.files || aiScanImage.files.length === 0) {
                        showToast('Thiếu ảnh', 'Vui lòng chọn ảnh phiếu đáp án để quét.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('image', aiScanImage.files[0]);

                    btnSubmitAiScan.disabled = true;
                    btnSubmitAiScan.classList.add('opacity-60', 'cursor-not-allowed');

                    closeAiScanModal();
                    window.aiProgress?.start({
                        title: 'Đang quét đáp án',
                        subtitle: 'AI đang nhận diện phiếu đáp án mẫu của mã đề {{ $examCode->code }}.',
                        status: 'Đang gửi ảnh sang AI Server...',
                        icon: 'document_scanner',
                    });

                    try {
                        const response = await fetch(window.sameOriginUrl(@json(route('teacher.exam-codes.answer-keys.scan-ai', $examCode))), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });

                        const result = await window.readJsonResponse(response);

                        if (!response.ok || result.status !== 'success') {
                            window.aiProgress?.fail(result.message || 'Không thể quét ảnh.');
                            showToast('Quét AI thất bại', result.message || 'Không thể quét ảnh.',
                                'error');
                            return;
                        }

                        const warnings = result.warnings || [];

                        window.aiProgress?.finish('Đã quét xong đáp án!');

                        fillAnswersFromAi(result.answers || {}, warnings);
                        renderAiWarnings(warnings);
                        closeAiScanModal();

                        if (warnings.length > 0) {
                            const multipleCount = warnings.filter((item) => item.type === 'multiple')
                                .length;
                            const blankCount = warnings.filter((item) => item.type === 'blank').length;

                            showToast(
                                'Cần kiểm tra lại đáp án',
                                `AI đã fill các câu hợp lệ. Tô đôi: ${multipleCount}. Bỏ trống: ${blankCount}. Các câu lỗi không được tự chọn đáp án.`,
                                'warning',
                                8000
                            );
                        } else {
                            showToast(
                                'Đã fill đáp án',
                                result.message ||
                                'AI đã điền đáp án lên form. Vui lòng kiểm tra lại trước khi lưu.',
                                'success'
                            );
                        }
                    } catch (error) {
                        const detail = error?.message || 'Không thể kết nối tới máy chủ.';
                        window.aiProgress?.fail(detail);
                        showToast('Quét AI thất bại', detail, 'error', 8000);
                    } finally {
                        btnSubmitAiScan.disabled = false;
                        btnSubmitAiScan.classList.remove('opacity-60', 'cursor-not-allowed');
                    }
                });
            }

            const excelModal = document.getElementById('excel-import-modal');
            const btnOpenExcelImport = document.getElementById('btn-open-excel-import');
            const btnCloseExcelImport = document.getElementById('btn-close-excel-import');
            const btnCancelExcelImport = document.getElementById('btn-cancel-excel-import');
            const excelImportForm = document.getElementById('excel-import-form');
            const excelImportFile = document.getElementById('excel-import-file');
            const btnSubmitExcelImport = document.getElementById('btn-submit-excel-import');

            function openExcelModal() {
                if (!excelModal) return;
                excelModal.classList.remove('hidden');
                excelModal.classList.add('flex');
            }

            function closeExcelModal() {
                if (!excelModal) return;
                excelModal.classList.add('hidden');
                excelModal.classList.remove('flex');
                if (excelImportForm) excelImportForm.reset();
            }

            if (btnOpenExcelImport) btnOpenExcelImport.addEventListener('click', openExcelModal);
            if (btnCloseExcelImport) btnCloseExcelImport.addEventListener('click', closeExcelModal);
            if (btnCancelExcelImport) btnCancelExcelImport.addEventListener('click', closeExcelModal);

            if (excelModal) {
                excelModal.addEventListener('click', (event) => {
                    if (event.target === excelModal) closeExcelModal();
                });
            }

            if (excelImportForm) {
                excelImportForm.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    if (!excelImportFile || !excelImportFile.files || excelImportFile.files.length === 0) {
                        showToast('Thiếu file', 'Vui lòng chọn file Excel/CSV để nhập.', 'warning');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('file', excelImportFile.files[0]);

                    btnSubmitExcelImport.disabled = true;
                    btnSubmitExcelImport.classList.add('opacity-60', 'cursor-not-allowed');

                    try {
                        const response = await fetch(
                            window.sameOriginUrl(@json(route('teacher.exam-codes.answer-keys.import-excel', $examCode))), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': @json(csrf_token()),
                                    'Accept': 'application/json',
                                },
                                body: formData,
                            });

                        const result = await response.json();

                        if (!response.ok || result.status !== 'success') {
                            showToast('Nhập Excel thất bại', result.message || 'Không đọc được file.',
                                'error');
                            return;
                        }

                        const warnings = result.warnings || [];
                        const importedCount = result.imported_count || 0;

                        fillAnswersFromAi(result.answers || {}, []);
                        renderAiWarnings(warnings, 'Cảnh báo khi nhập Excel');
                        closeExcelModal();

                        if (importedCount === 0) {
                            showToast('Không có đáp án',
                                result.message || 'Không đọc được đáp án nào từ file.', 'warning',
                                8000);
                        } else if (warnings.length > 0) {
                            showToast('Đã nhập, cần kiểm tra', result.message, 'warning', 8000);
                        } else {
                            showToast('Đã nhập đáp án',
                                result.message ||
                                'Đã điền đáp án từ Excel. Vui lòng kiểm tra lại trước khi lưu.',
                                'success');
                        }
                    } catch (error) {
                        showToast('Lỗi kết nối', 'Không gửi được file. Vui lòng thử lại.', 'error');
                    } finally {
                        btnSubmitExcelImport.disabled = false;
                        btnSubmitExcelImport.classList.remove('opacity-60', 'cursor-not-allowed');
                    }
                });
            }

            function refreshAnswerUI() {
                let selectedCount = 0;

                document.querySelectorAll('.answer-row').forEach((row) => {
                    const checked = row.querySelector('.answer-radio:checked');
                    const status = row.querySelector('.answer-status');

                    row.querySelectorAll('.answer-option').forEach((label) => {
                        const dot = label.querySelector('.answer-bubble-dot');

                        label.classList.remove(
                            'border-sky-700',
                            'bg-sky-50',
                            'dark:border-sky-400',
                            'dark:bg-sky-950'
                        );

                        label.classList.add(
                            'border-slate-500',
                            'bg-white',
                            'hover:border-sky-500',
                            'dark:border-slate-500',
                            'dark:bg-slate-900'
                        );

                        if (dot) {
                            dot.classList.remove('bg-sky-600', 'dark:bg-sky-300', 'opacity-100');
                            dot.classList.add('opacity-0');
                        }
                    });

                    if (checked) {
                        selectedCount++;

                        row.classList.add('bg-sky-50', 'dark:bg-sky-950/40');

                        const selectedLabel = checked.closest('.answer-option');
                        const dot = selectedLabel.querySelector('.answer-bubble-dot');

                        selectedLabel.classList.remove(
                            'border-slate-500',
                            'bg-white',
                            'hover:border-sky-500',
                            'dark:border-slate-500',
                            'dark:bg-slate-900'
                        );

                        selectedLabel.classList.add(
                            'border-sky-700',
                            'bg-sky-50',
                            'dark:border-sky-400',
                            'dark:bg-sky-950'
                        );

                        if (dot) {
                            dot.classList.remove('opacity-0');
                            dot.classList.add('bg-sky-600', 'dark:bg-sky-300', 'opacity-100');
                        }

                        if (status) {
                            status.textContent = 'Đã chọn';
                        }
                    } else {
                        row.classList.remove('bg-sky-50', 'dark:bg-sky-950/40');

                        if (status) {
                            status.textContent = 'Chưa chọn';
                        }
                    }
                });

                const percent = questionCount > 0 ? Math.round((selectedCount / questionCount) * 100) : 0;

                if (progressText) {
                    progressText.textContent = `${selectedCount}/${questionCount}`;
                }

                if (progressBar) {
                    progressBar.style.width = `${percent}%`;
                }
            }

            document.querySelectorAll('.answer-radio').forEach((radio) => {
                radio.addEventListener('change', refreshAnswerUI);
            });

            if (clearButton) {
                clearButton.addEventListener('click', () => {
                    openConfirmModal({
                        title: 'Xóa toàn bộ lựa chọn',
                        message: 'Bạn có chắc chắn muốn bỏ chọn toàn bộ đáp án trên màn hình không?',
                        confirmText: 'Xóa chọn',
                        cancelText: 'Hủy',
                        type: 'warning',
                        onConfirm: () => {
                            document.querySelectorAll('.answer-radio').forEach((radio) => {
                                radio.checked = false;
                            });

                            refreshAnswerUI();
                            clearAiWarnings();

                            showToast('Đã xóa chọn',
                                'Toàn bộ đáp án trên màn hình đã được bỏ chọn.', 'info');
                        }
                    });
                });
            }

            refreshAnswerUI();
        });
    </script>
@endsection

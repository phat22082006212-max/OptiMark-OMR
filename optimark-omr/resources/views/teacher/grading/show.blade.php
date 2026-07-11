@extends('layouts.app')

@section('page_title', 'Chi tiết bài chấm')

@section('content')
    @php
        $exam = $submission->exam;
        $examCode = $submission->examCode;
        $examCodes = $exam->examCodes ?? collect([$examCode]);

        $details = $submission->result_details ?? [];
        if (is_string($details)) {
            $decodedDetails = json_decode($details, true);
            $details = is_array($decodedDetails) ? $decodedDetails : [];
        }

        $warnings = $submission->warnings ?? [];
        if (is_string($warnings)) {
            $decodedWarnings = json_decode($warnings, true);
            $warnings = is_array($decodedWarnings) ? $decodedWarnings : [];
        }

        $aiAnswers = $submission->answers ?? [];
        if (is_string($aiAnswers)) {
            $decodedAiAnswers = json_decode($aiAnswers, true);
            $aiAnswers = is_array($decodedAiAnswers) ? $decodedAiAnswers : [];
        }

        $finalAnswers = $submission->final_answers ?? [];
        if (is_string($finalAnswers)) {
            $decodedFinalAnswers = json_decode($finalAnswers, true);
            $finalAnswers = is_array($decodedFinalAnswers) ? $decodedFinalAnswers : [];
        }

        $manualOverrides = $submission->manual_overrides ?? [];
        if (is_string($manualOverrides)) {
            $decodedManualOverrides = json_decode($manualOverrides, true);
            $manualOverrides = is_array($decodedManualOverrides) ? $decodedManualOverrides : [];
        }

        $hasReviewed = !empty($finalAnswers);
        $reviewLogs = $submission->reviewLogs ?? collect();
        $canReviewSubmission = auth()->user()?->hasPermission('submission.review') ?? false;
        $canUploadSubmission = auth()->user()?->hasPermission('submission.upload') ?? false;

        $originalArtifact = $submission->artifacts->firstWhere('artifact_type', 'original');
        $originalImagePath = $submission->original_image_path ?: optional($originalArtifact)->file_path;
        $originalImageUrl = $originalImagePath ? asset('storage/' . ltrim($originalImagePath, '/')) : null;

        $annotatedImagePath = $submission->annotated_image_path;
        $annotatedImageUrl = $annotatedImagePath ? asset('storage/' . ltrim($annotatedImagePath, '/')) : null;

        $multipleWarningsByQuestion = collect($warnings)
            ->filter(function ($warning) {
                return is_array($warning) && ($warning['type'] ?? '') === 'multiple' && isset($warning['question']);
            })
            ->keyBy(function ($warning) {
                return (string) $warning['question'];
            });

        $hasExamCodeMismatch = collect($warnings)->contains(function ($warning) {
            return is_array($warning) && ($warning['type'] ?? '') === 'exam_code_mismatch';
        });

        $options = ['A', 'B', 'C', 'D'];
        $questionCount = (int) $submission->total_questions;
        $questionGroups = array_chunk(range(1, $questionCount), 20);
        $sheetColumnCount = max(1, count($questionGroups));

        $cleanDigitValue = function ($value, int $maxLength = 10) {
            $value = trim((string) $value);

            if ($value === '' || str_starts_with(strtoupper($value), 'UNKNOWN')) {
                return '';
            }

            // Giữ dấu '?' để đánh dấu cột AI đọc chưa chắc chắn, tránh dồn các chữ số lại.
            $digits = preg_replace('/[^0-9?]/', '', $value);

            return strlen($digits) > $maxLength ? substr($digits, -$maxLength) : $digits;
        };

        $studentCodeValue = $cleanDigitValue($submission->student_code);
        $detectedExamCodeValue = $cleanDigitValue($submission->detected_exam_code);
        $sheetNumberValue = $cleanDigitValue($submission->sheet_number);

        $digitRows = range(0, 9);

        $digitFields = [
            [
                'id' => 'student_code',
                'label' => 'Mã số sinh viên trên phiếu',
                'length' => 10,
                'value' => $studentCodeValue,
                'hidden_id' => 'review-student-code',
            ],
            [
                'id' => 'detected_exam_code',
                'label' => 'Mã đề thi',
                'length' => 3,
                'value' => $detectedExamCodeValue,
                'hidden_id' => 'review-detected-exam-code',
            ],
            [
                'id' => 'sheet_number',
                'label' => 'Số thứ tự',
                'length' => 2,
                'value' => $sheetNumberValue,
                'hidden_id' => 'review-sheet-number',
            ],
        ];

        $statusSummaryMap = [
            'graded' => [
                'label' => 'Đã chấm',
                'class' =>
                    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
            ],
            'warning' => [
                'label' => 'Cảnh báo',
                'class' =>
                    'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
            ],
            'manual_review' => [
                'label' => 'Cần kiểm tra',
                'class' =>
                    'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
            ],
            'reviewed' => [
                'label' => 'Đã hiệu chỉnh',
                'class' =>
                    'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300',
            ],
        ];

        $submissionStatus = (string) ($submission->status ?? 'graded');
        $statusSummary = $statusSummaryMap[$submissionStatus] ?? [
            'label' => $submissionStatus,
            'class' =>
                'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
        ];
        $backToGradingUrl = route(
            'teacher.grading.index',
            request()->only(['exam_id', 'exam_code_id', 'status', 'student_code', 'batch_id']),
        );

        $backToResultsUrl = route(
            'teacher.results.index',
            array_filter([
                'exam_id' => $submission->exam_id,
                'exam_code_id' => $submission->exam_code_id,
                'batch_id' => request('batch_id'),
            ]),
        );
    @endphp

    <style>
        .omr-paper {
            background:
                linear-gradient(#f8fafc, #f8fafc) padding-box,
                linear-gradient(135deg, #d8dee8, #f1f5f9) border-box;
        }

        .omr-answer-sheet {
            display: grid;
            gap: 8px;
        }

        .digit-bubble-input:checked+.digit-bubble {
            border-color: #1d4ed8 !important;
            background: #2563eb !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.16);
        }

        #review-section.review-mode .omr-bubble-input:checked+.omr-bubble {
            border-color: #1d4ed8 !important;
            background: #2563eb !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.16);
        }

        .omr-bubble,
        .digit-bubble {
            cursor: default;
        }

        #review-section.review-mode .omr-bubble,
        #review-section.review-mode .digit-bubble {
            cursor: pointer;
        }

        .digit-clear-btn {
            display: none;
        }

        #review-section.review-mode .digit-clear-btn {
            display: inline-flex;
        }

        .review-meta-select {
            pointer-events: none;
        }

        #review-section.review-mode .review-meta-select {
            pointer-events: auto;
        }

        .omr-paper-scroll {
            overflow-x: auto;
        }

        .omr-digit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .omr-digit-grid > :first-child {
            grid-column: span 2;
        }

        @media (min-width: 1024px) {
            .omr-digit-grid {
                grid-template-columns: 360px 150px 120px;
                justify-content: center;
            }

            .omr-digit-grid > :first-child {
                grid-column: auto;
            }
        }

        /* Mobile: tách phiếu thành từng hàng dọc, mỗi nhóm 20 câu là 1 hàng riêng. */
        @media (max-width: 1023.98px) {
            .omr-answer-sheet {
                grid-template-columns: 1fr !important;
            }
        }
    </style>

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Dashboard',
                'url' => route('teacher.dashboard'),
                'icon' => 'home',
            ],
            [
                'label' => 'Chấm bài',
                'url' => route('teacher.grading.index'),
            ],
            [
                'label' => 'Bài chấm ' . $submission->student_code,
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
                                Mã đề chấm {{ $examCode->code }}
                            </span>

                            @if ($submission->detected_exam_code)
                                <span
                                    class="inline-flex items-center rounded-lg border {{ $hasExamCodeMismatch ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300' : 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300' }} px-2 py-1 text-[10px] font-bold">
                                    AI đọc mã đề {{ $submission->detected_exam_code }}
                                </span>
                            @endif

                            @if ($submission->sheet_number)
                                <span
                                    class="inline-flex items-center rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">
                                    STT {{ $submission->sheet_number }}
                                </span>
                            @endif

                            <span
                                class="inline-flex items-center rounded-lg bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                {{ $questionCount }} câu
                            </span>

                            <span
                                class="inline-flex items-center rounded-lg border px-2 py-1 text-[10px] font-bold {{ $statusSummary['class'] }}">
                                {{ $statusSummary['label'] }}
                            </span>

                        </div>

                        <h1 class="truncate text-[20px] font-extrabold text-slate-900 dark:text-slate-100">
                            Chi tiết bài chấm
                        </h1>

                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $exam->subject_name }} · MSSV: {{ $submission->student_code }} ·
                            {{ optional($submission->graded_at)->format('d/m/Y H:i') }}
                        </p>
                    </div>

                    @if (!empty($previousSubmission))
                        <a href="{{ route('teacher.grading.show', array_merge(['submission' => $previousSubmission->id], request()->query())) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            <x-icon name="chevron_left" class="text-[15px]" />
                            Bài trước
                        </a>
                    @else
                        <span
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 text-[11px] font-semibold text-slate-400 dark:border-slate-800 dark:bg-slate-950">
                            <x-icon name="chevron_left" class="text-[15px]" />
                            Bài trước
                        </span>
                    @endif

                    @if (!empty($totalInNav) && $totalInNav > 0)
                        <span
                            class="inline-flex items-center rounded-lg border border-violet-200 bg-violet-50 px-2 py-1 text-[10px] font-bold text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-300">
                            Bài {{ $currentPosition ?? 1 }}/{{ $totalInNav }}
                        </span>
                    @endif

                    @if (!empty($nextSubmission))
                        <a href="{{ route('teacher.grading.show', array_merge(['submission' => $nextSubmission->id], request()->query())) }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            Bài sau
                            <x-icon name="chevron_right" class="text-[15px]" />
                        </a>
                    @else
                        <span
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 text-[11px] font-semibold text-slate-400 dark:border-slate-800 dark:bg-slate-950">
                            Bài sau
                            <x-icon name="chevron_right" class="text-[15px]" />
                        </span>
                    @endif

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <a href="{{ $backToGradingUrl }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                            <x-icon name="arrow_back" class="text-[15px]" />
                            Quay lại danh sách
                        </a>

                        <a href="{{ $backToResultsUrl }}"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-300 bg-white px-3 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-50 dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                            <x-icon name="leaderboard" class="text-[15px]" />
                            Xem kết quả
                        </a>

                        @if ($canUploadSubmission)
                            <button type="button" id="btn-open-regrade"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-3 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                <x-icon name="restart_alt" class="text-[15px]" />
                                Chấm lại
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <div class="app-card p-3 ui-reveal">
                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Mã sinh viên</div>
                <div class="mt-1 truncate font-mono text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                    {{ $submission->student_code }}</div>
            </div>

            <div class="rounded-lg border border-sky-200 bg-sky-50 p-3 dark:border-sky-900 dark:bg-sky-950/40">
                <div class="text-[10px] font-bold uppercase text-sky-600 dark:text-sky-300">Điểm</div>
                <div class="mt-1 text-[18px] font-extrabold text-sky-700 dark:text-sky-300">{{ $submission->score }}
                </div>
            </div>

            <div
                class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Đúng</div>
                <div class="mt-1 text-[18px] font-extrabold text-emerald-700 dark:text-emerald-300">
                    {{ $submission->correct_count }}</div>
            </div>

            <div class="rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-900 dark:bg-red-950/40">
                <div class="text-[10px] font-bold uppercase text-red-700 dark:text-red-300">Sai</div>
                <div class="mt-1 text-[18px] font-extrabold text-red-700 dark:text-red-300">{{ $submission->wrong_count }}
                </div>
            </div>

            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950/40">
                <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">Trống</div>
                <div class="mt-1 text-[18px] font-extrabold text-amber-700 dark:text-amber-300">
                    {{ $submission->blank_count }}</div>
            </div>

            <div
                class="rounded-lg border border-orange-200 bg-orange-50 p-3 dark:border-orange-900 dark:bg-orange-950/40">
                <div class="text-[10px] font-bold uppercase text-orange-700 dark:text-orange-300">Tô đôi</div>
                <div class="mt-1 text-[18px] font-extrabold text-orange-700 dark:text-orange-300">
                    {{ $submission->multiple_count }}</div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header ui-reveal">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="report" class="text-[17px] text-amber-600 dark:text-amber-300" />
                            Cảnh báo AI
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Các cảnh báo do AI phát hiện trong
                            quá trình quét phiếu.</p>
                    </div>

                    <span
                        class="inline-flex w-fit items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                        {{ count($warnings) }} cảnh báo
                    </span>
                </div>
            </div>

            <div class="app-card-body ui-reveal">
                @if (count($warnings) > 0)
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($warnings as $warning)
                            @php
                                $warningType = is_array($warning) ? $warning['type'] ?? 'warning' : 'warning';

                                $warningClass = match ($warningType) {
                                    'multiple'
                                        => 'border-orange-200 bg-orange-50 text-orange-800 dark:border-orange-900 dark:bg-orange-950/40 dark:text-orange-200',
                                    'blank'
                                        => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200',
                                    'missing_student_code'
                                        => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200',
                                    'uncertain_student_code'
                                        => 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200',
                                    'exam_code_mismatch'
                                        => 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200',
                                    default
                                        => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200',
                                };

                                $warningLabel = match ($warningType) {
                                    'multiple' => 'Tô nhiều đáp án',
                                    'blank' => 'Bỏ trống',
                                    'missing_student_code' => 'Chưa đọc được MSSV',
                                    'uncertain_student_code' => 'MSSV đọc lỗi cột',
                                    'exam_code_mismatch' => 'Sai mã đề',
                                    default => 'Cảnh báo',
                                };
                            @endphp

                            <div class="rounded-lg border p-2 text-[11px] leading-5 {{ $warningClass }}">
                                <div class="mb-1 flex items-center justify-between gap-2 font-bold">
                                    <span>{{ $warningLabel }}</span>

                                    @if (is_array($warning) && isset($warning['question']))
                                        <span class="font-mono text-[10px]">Câu {{ $warning['question'] }}</span>
                                    @endif
                                </div>

                                <div>{{ is_array($warning) ? $warning['message'] ?? 'Cần kiểm tra lại.' : $warning }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div
                        class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-[11px] text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        Không có cảnh báo.
                    </div>
                @endif
            </div>
        </section>

        <section id="review-section" class="app-card ui-reveal">
            <div class="app-card-header ui-reveal">
                <div class="flex flex-col gap-3">
                    <div class="flex flex-col gap-3 xl:flex-row xl:items-start xl:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <x-icon name="fact_check" class="text-[17px] text-sky-700 dark:text-sky-300" />
                                Phiếu kết quả bài thi
                            </h2>
                            <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">MSSV, mã đề, STT và đáp án đều
                                sửa bằng cách chọn ô tròn như phiếu thật.</p>
                        </div>

                        @if ($canReviewSubmission)
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="btn-enable-review"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-sky-300 bg-white px-3 text-[11px] font-semibold text-sky-700 hover:bg-sky-50 dark:border-sky-800 dark:bg-slate-900 dark:text-sky-300 dark:hover:bg-sky-950/30">
                                <x-icon name="edit" class="text-[15px]" /> Bật chỉnh sửa
                            </button>

                            <button type="button" id="btn-cancel-review"
                                class="hidden h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <x-icon name="close" class="text-[15px]" /> Hủy
                            </button>

                            <button type="button" id="btn-save-review"
                                class="hidden h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white hover:bg-sky-700">
                                <x-icon name="save" class="text-[15px]" /> Lưu hiệu chỉnh
                            </button>
                        </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2 text-[10px] font-bold">
                        <span
                            class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-sky-700"><span
                                class="h-2 w-2 rounded-full bg-sky-600"></span>Đáp án đúng</span>
                        <span
                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-red-700"><span
                                class="h-2 w-2 rounded-full bg-red-600"></span>Thí sinh chọn sai</span>
                        <span
                            class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-amber-700"><span
                                class="h-2 w-2 rounded-full bg-amber-500"></span>Dòng có cảnh báo / tô đôi</span>
                        <span
                            class="inline-flex items-center gap-1 rounded-lg border border-violet-200 bg-violet-50 px-2 py-1 text-violet-700"><span
                                class="h-2 w-2 rounded-full bg-violet-600"></span>Đã hiệu chỉnh</span>
                    </div>
                </div>
            </div>

            @if ($canReviewSubmission)
            <div id="review-note-panel"
                class="hidden border-b border-slate-200 bg-sky-50/60 px-4 py-3 dark:border-slate-800 dark:bg-sky-950/20">
                <label class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-sky-700 dark:text-sky-300">Ghi
                    chú hiệu chỉnh</label>
                <textarea id="review-note" rows="2"
                    class="w-full rounded-lg border border-sky-200 bg-white px-3 py-2 text-[11px] text-slate-800 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100 dark:border-sky-900 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
                    placeholder="Ví dụ: AI nhận sai MSSV, mã đề hoặc câu 12 có vết bôi xóa nên chọn lại đáp án."></textarea>
                <p class="mt-1 text-[10px] text-sky-700 dark:text-sky-300">Khi lưu, hệ thống sẽ ghi lại người sửa, thời
                    gian sửa, thông tin trước/sau và ghi chú này.</p>
            </div>
            @endif

            <div class="app-card-body ui-reveal">
                <form id="review-form">
                    @csrf

                    <div class="omr-paper-scroll">
                        <div
                            class="omr-paper omr-paper-inner rounded-lg border border-slate-300 bg-slate-50 p-4 shadow-sm">
                            <div class="mb-4 text-center">
                                <div class="text-[18px] font-extrabold tracking-wide text-slate-900">PHIẾU KẾT QUẢ BÀI THI
                                </div>
                                <div class="mt-1 text-[11px] text-slate-500">Dữ liệu AI nhận diện và kết quả đã hiệu chỉnh
                                </div>
                            </div>

                            <div class="mb-4 space-y-3">
                                <div class="omr-digit-grid">
                                    @foreach ($digitFields as $field)
                                        @php
                                            // Giữ '?' làm cột trống (AI đọc chưa chắc chắn) để không dồn số.
                                            $fieldValue = preg_replace('/[^0-9?]/', '', (string) $field['value']);
                                            $fieldDigits = str_split(
                                                str_pad($fieldValue, $field['length'], ' ', STR_PAD_RIGHT),
                                            );
                                        @endphp

                                        <div class="rounded-lg border border-slate-300 bg-white p-2">
                                            <div class="mb-2 flex items-center justify-between gap-2">
                                                <div>
                                                    <div class="text-[11px] font-extrabold text-slate-800">
                                                        {{ $field['label'] }}</div>
                                                    <div class="text-[9px] text-slate-500">Chọn mỗi cột 1 số từ 0 đến 9
                                                    </div>
                                                </div>

                                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[11px] font-bold text-slate-700"
                                                    data-digit-preview="{{ $field['id'] }}">
                                                    {{ $fieldValue !== '' ? $fieldValue : '--' }}
                                                </div>
                                            </div>

                                            <input type="hidden" id="{{ $field['hidden_id'] }}"
                                                data-digit-hidden="{{ $field['id'] }}" value="{{ $fieldValue }}">

                                            <div class="overflow-x-auto">
                                                <div class="min-w-max rounded-lg border border-slate-200">
                                                    <div class="grid border-b border-slate-200 bg-slate-100"
                                                        style="grid-template-columns: 34px repeat({{ $field['length'] }}, 30px);">
                                                        <div
                                                            class="border-r border-slate-200 px-1 py-1 text-center text-[9px] font-bold">
                                                            Số</div>
                                                        @for ($col = 0; $col < $field['length']; $col++)
                                                            <div
                                                                class="border-r border-slate-200 px-1 py-1 text-center text-[9px] font-bold last:border-r-0">
                                                                {{ $col + 1 }}</div>
                                                        @endfor
                                                    </div>

                                                    @foreach ($digitRows as $digit)
                                                        <div class="grid border-b border-slate-100 last:border-b-0"
                                                            style="grid-template-columns: 34px repeat({{ $field['length'] }}, 30px);">
                                                            <div
                                                                class="flex items-center justify-center border-r border-slate-200 text-[9px] font-bold text-slate-600">
                                                                {{ $digit }}</div>

                                                            @for ($col = 0; $col < $field['length']; $col++)
                                                                @php
                                                                    $currentDigit = $fieldDigits[$col] ?? '';
                                                                    $isChecked =
                                                                        trim($currentDigit) !== '' &&
                                                                        (string) $currentDigit === (string) $digit;
                                                                @endphp

                                                                <label
                                                                    class="flex cursor-pointer items-center justify-center border-r border-slate-100 px-1 py-1 last:border-r-0">
                                                                    <input type="radio"
                                                                        name="digit_{{ $field['id'] }}[{{ $col }}]"
                                                                        value="{{ $digit }}"
                                                                        class="digit-bubble-input sr-only"
                                                                        data-digit-field="{{ $field['id'] }}"
                                                                        data-digit-col="{{ $col }}" disabled
                                                                        @checked($isChecked)>
                                                                    <span
                                                                        class="digit-bubble flex h-5 w-5 items-center justify-center rounded-full border border-slate-400 bg-white text-[8px] font-bold text-slate-500 transition">{{ $digit }}</span>
                                                                </label>
                                                            @endfor
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <button type="button"
                                                class="digit-clear-btn mt-2 hidden items-center justify-center rounded-lg border border-slate-300 bg-white px-2 py-1 text-[10px] font-bold text-slate-600 hover:bg-slate-50"
                                                data-clear-digit-field="{{ $field['id'] }}">Xóa chọn</button>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="rounded-lg border border-slate-300 bg-white p-2">
                                    <label class="mb-1 block text-[10px] font-bold text-slate-500">Mã đề dùng để
                                        chấm</label>
                                    <select id="review-exam-code-id"
                                        class="review-meta-select w-full rounded-lg border border-slate-300 bg-slate-50 px-2 py-1 text-[12px] font-bold text-slate-900 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                                        disabled>
                                        @foreach ($examCodes->sortBy('code') as $itemExamCode)
                                            <option value="{{ $itemExamCode->id }}"
                                                data-code="{{ $itemExamCode->code }}" @selected((int) $submission->exam_code_id === (int) $itemExamCode->id)>
                                                {{ $itemExamCode->code }}</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-2 text-[9px] leading-4 text-slate-500">Tick mã đề bên trái. Nếu mã đề
                                        tồn
                                        tại trong kỳ thi, hệ thống tự chọn mã đề dùng để chấm.</p>
                                </div>
                            </div>

                            <div class="omr-answer-sheet"
                                style="grid-template-columns: repeat({{ $sheetColumnCount }}, minmax(0, 1fr));">
                                @foreach ($questionGroups as $group)
                                    <div class="overflow-hidden rounded-lg border border-slate-300 bg-white">
                                        <div
                                            class="grid grid-cols-[40px_repeat(4,minmax(0,1fr))] border-b border-slate-300 bg-slate-100 text-center text-[10px] font-extrabold text-slate-700">
                                            <div class="border-r border-slate-300 px-1 py-2">CÂU</div>
                                            <div class="border-r border-slate-300 px-1 py-2">A</div>
                                            <div class="border-r border-slate-300 px-1 py-2">B</div>
                                            <div class="border-r border-slate-300 px-1 py-2">C</div>
                                            <div class="px-1 py-2">D</div>
                                        </div>

                                        @foreach ($group as $questionNumber)
                                            @php
                                                $key = (string) $questionNumber;
                                                $item = $details[$key] ?? [];
                                                $correctOption = strtoupper((string) ($item['correct_option'] ?? ''));
                                                $aiOption = strtoupper(
                                                    (string) ($aiAnswers[$key] ??
                                                        ($aiAnswers[$questionNumber] ??
                                                            ($item['student_option'] ?? ''))),
                                                );
                                                $finalOption = strtoupper(
                                                    (string) ($finalAnswers[$key] ??
                                                        ($finalAnswers[$questionNumber] ?? '')),
                                                );
                                                $displayOption = $hasReviewed ? $finalOption : $aiOption;

                                                if (!in_array($displayOption, ['A', 'B', 'C', 'D'], true)) {
                                                    $displayOption = '';
                                                }

                                                $baseStatus = (string) ($item['status'] ?? 'blank');
                                                $multipleWarning = $multipleWarningsByQuestion->get($key);
                                                $multipleOptions = [];

                                                if ($multipleWarning) {
                                                    $multipleOptions = collect($multipleWarning['options'] ?? [])
                                                        ->map(fn($option) => strtoupper((string) $option))
                                                        ->filter()
                                                        ->unique()
                                                        ->values()
                                                        ->toArray();
                                                }

                                                $isMultiple = !$hasReviewed && count($multipleOptions) >= 2;
                                                $detectedOptions = $isMultiple
                                                    ? $multipleOptions
                                                    : ($displayOption !== ''
                                                        ? [$displayOption]
                                                        : []);

                                                if ($hasReviewed) {
                                                    if ($displayOption === '') {
                                                        $questionStatus = 'blank';
                                                    } elseif ($displayOption === $correctOption) {
                                                        $questionStatus = 'correct';
                                                    } else {
                                                        $questionStatus = 'wrong';
                                                    }
                                                } else {
                                                    $questionStatus = $isMultiple ? 'multiple' : $baseStatus;
                                                }

                                                $isManualChanged = array_key_exists($key, $manualOverrides);
                                                $rowClass = match ($questionStatus) {
                                                    'correct' => 'bg-emerald-50/70',
                                                    'wrong' => 'bg-red-50/70',
                                                    'multiple' => 'bg-amber-50',
                                                    default => 'bg-amber-50/40',
                                                };
                                            @endphp

                                            <div class="grid grid-cols-[40px_repeat(4,minmax(0,1fr))] border-b border-slate-200 text-[10px] last:border-b-0 {{ $rowClass }}"
                                                data-question-card="{{ $key }}">
                                                <div
                                                    class="flex items-center justify-center border-r border-slate-200 px-1 py-1.5 font-bold text-slate-700">
                                                    {{ $questionNumber }}</div>

                                                @foreach ($options as $option)
                                                    @php
                                                        $isDetected = in_array($option, $detectedOptions, true);
                                                        $isCorrectOption = $option === $correctOption;
                                                        $isChecked = $displayOption === $option;
                                                        $bubbleClass = 'border-slate-400 bg-white text-slate-500';
                                                        $titleText = '';

                                                        if ($isMultiple && $isDetected) {
                                                            $bubbleClass = 'border-amber-500 bg-amber-400 text-white';
                                                            $titleText = 'AI nhận diện trong câu tô đôi';
                                                        } elseif ($isCorrectOption) {
                                                            $bubbleClass = 'border-sky-700 bg-sky-600 text-white';
                                                            $titleText = $isDetected
                                                                ? 'Thí sinh chọn đúng'
                                                                : 'Đáp án đúng';
                                                        } elseif ($isDetected) {
                                                            $bubbleClass = 'border-red-600 bg-red-600 text-white';
                                                            $titleText = 'Thí sinh chọn sai';
                                                        } elseif ($isMultiple) {
                                                            $bubbleClass =
                                                                'border-amber-300 bg-amber-50 text-amber-700';
                                                            $titleText = 'Câu có cảnh báo tô đôi';
                                                        }
                                                    @endphp

                                                    <label
                                                        class="flex items-center justify-center border-r border-slate-200 px-1 py-1.5 last:border-r-0"
                                                        title="{{ $titleText }}">
                                                        <input type="radio" name="answers[{{ $key }}]"
                                                            value="{{ $option }}"
                                                            class="omr-bubble-input review-answer-input sr-only"
                                                            data-question="{{ $key }}"
                                                            data-option="{{ $option }}" disabled
                                                            @checked($isChecked)>
                                                        <span
                                                            class="omr-bubble flex h-6 w-6 items-center justify-center rounded-full border-[1.5px] text-[9px] font-extrabold transition {{ $bubbleClass }}">{{ $option }}</span>
                                                    </label>
                                                @endforeach

                                                <label class="review-blank-label hidden px-2 py-1">
                                                    <input type="radio" name="answers[{{ $key }}]"
                                                        value="" class="review-answer-input"
                                                        data-question="{{ $key }}" data-option="" disabled
                                                        @checked($displayOption === '')>
                                                    <span class="text-[9px] font-bold text-slate-500">Bỏ chọn</span>
                                                </label>

                                                @if ($isManualChanged)
                                                    <div
                                                        class="col-span-5 border-t border-violet-100 bg-violet-50 px-2 py-1 text-[9px] font-bold text-violet-700">
                                                        Đã hiệu chỉnh</div>
                                                @endif

                                                @if ($isMultiple)
                                                    <div
                                                        class="col-span-5 border-t border-amber-100 bg-amber-50 px-2 py-1 text-[9px] font-bold text-amber-700">
                                                        AI nhận diện: {{ implode(', ', $multipleOptions) }}. Không tự
                                                        chọn
                                                        đáp án.</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header ui-reveal">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                            <x-icon name="image" class="text-[17px] text-sky-700 dark:text-sky-300" />
                            Ảnh bài làm
                        </h2>
                        <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Một bên là ảnh gốc, một bên là ảnh
                            đã xử lý / làm phẳng / vẽ box.</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($originalImageUrl)
                            <a href="{{ $originalImageUrl }}" target="_blank"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                <x-icon name="open_in_new" class="text-[15px]" /> Mở ảnh gốc
                            </a>
                        @endif

                        @if ($annotatedImageUrl)
                            <a href="{{ $annotatedImageUrl }}" target="_blank"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[11px] font-semibold text-white hover:bg-sky-700">
                                <x-icon name="visibility" class="text-[15px]" /> Mở ảnh xử lý
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="app-card-body ui-reveal">
                @if ($annotatedImageUrl || $originalImageUrl)
                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                        <div
                            class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                            <div
                                class="flex items-center justify-between border-b border-slate-200 px-3 py-2 dark:border-slate-800">
                                <div
                                    class="flex items-center gap-2 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                    <x-icon name="description" class="text-[15px]" /> Ảnh gốc
                                </div>
                                <span
                                    class="max-w-[180px] truncate text-[10px] text-slate-500">{{ $submission->original_filename }}</span>
                            </div>

                            @if ($originalImageUrl)
                                <a href="{{ $originalImageUrl }}" target="_blank" class="block">
                                    <img src="{{ $originalImageUrl }}" alt="Ảnh gốc bài làm"
                                        class="max-h-[720px] w-full object-contain">
                                </a>
                            @else
                                <div class="p-6 text-center text-[11px] text-slate-500">Chưa có ảnh gốc.</div>
                            @endif
                        </div>

                        <div
                            class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                            <div
                                class="flex items-center justify-between border-b border-slate-200 px-3 py-2 dark:border-slate-800">
                                <div
                                    class="flex items-center gap-2 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                    <x-icon name="select_check_box" class="text-[15px]" /> Ảnh đã xử
                                    lý
                                </div>
                                <span
                                    class="text-[10px] text-slate-500">{{ $annotatedImageUrl ? 'Đã tạo' : 'Chưa tạo' }}</span>
                            </div>

                            @if ($annotatedImageUrl)
                                <a href="{{ $annotatedImageUrl }}" target="_blank" class="block">
                                    <img src="{{ $annotatedImageUrl }}" alt="Ảnh đã xử lý"
                                        class="max-h-[720px] w-full object-contain">
                                </a>
                            @else
                                <div class="flex min-h-[260px] flex-col items-center justify-center p-6 text-center">
                                    <x-icon name="image_not_supported" class="text-[34px] text-slate-400" />
                                    <div class="mt-2 text-[12px] font-bold text-slate-700 dark:text-slate-200">Chưa có ảnh
                                        xử lý</div>
                                    <p class="mt-1 max-w-[260px] text-[11px] leading-5 text-slate-500 dark:text-slate-400">
                                        Chấm bài mới sẽ có ảnh đã làm phẳng và vẽ box tại đây.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    <div
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                        Bài chấm này chưa có ảnh lưu trữ.</div>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
            <section class="app-card ui-reveal">
                <div class="app-card-header ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <x-icon name="manage_history" class="text-[17px] text-violet-600 dark:text-violet-300" />
                        Lịch sử hiệu chỉnh
                    </h2>
                </div>

                <div class="app-card-body ui-reveal">
                    @if ($reviewLogs->count() > 0)
                        <div class="space-y-2">
                            @foreach ($reviewLogs as $log)
                                <div
                                    class="rounded-lg border border-violet-200 bg-violet-50 p-3 text-[11px] leading-5 text-violet-800 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-200">
                                    <div class="mb-2 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="font-bold">
                                            {{ optional($log->reviewer)->name ?? 'Người dùng #' . $log->reviewed_by }}
                                        </div>
                                        <div class="font-mono text-[10px]">
                                            {{ optional($log->created_at)->format('d/m/Y H:i') }}</div>
                                    </div>

                                    @php
                                        $changed = $log->changed_questions ?? [];

                                        if (is_string($changed)) {
                                            $decodedChanged = json_decode($changed, true);
                                            $changed = is_array($decodedChanged) ? $decodedChanged : [];
                                        }

                                        $metadataChanges = $log->metadata_changes ?? [];

                                        if (is_string($metadataChanges)) {
                                            $decodedMetadataChanges = json_decode($metadataChanges, true);
                                            $metadataChanges = is_array($decodedMetadataChanges)
                                                ? $decodedMetadataChanges
                                                : [];
                                        }
                                    @endphp

                                    <div class="text-[10px] font-bold">Sửa {{ count($changed) }} câu</div>

                                    @if (!empty($changed))
                                        <div class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2 lg:grid-cols-3">
                                            @foreach ($changed as $change)
                                                <div
                                                    class="rounded-lg bg-white/70 p-2 font-mono text-[10px] dark:bg-slate-950/40">
                                                    Câu {{ $change['question_number'] ?? '?' }}:
                                                    {{ ($change['from'] ?? '') !== '' ? $change['from'] : '--' }}
                                                    →
                                                    {{ ($change['to'] ?? '') !== '' ? $change['to'] : '--' }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if (!empty($metadataChanges))
                                        <div class="mt-2 rounded-lg bg-white/70 p-2 text-[10px] dark:bg-slate-950/40">
                                            <div class="mb-1 font-bold">Thông tin đã hiệu chỉnh:</div>
                                            @foreach ($metadataChanges as $metaChange)
                                                <div>
                                                    {{ $metaChange['label'] ?? ($metaChange['field'] ?? 'Thông tin') }}:
                                                    {{ $metaChange['from'] ?? '--' }} → {{ $metaChange['to'] ?? '--' }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($log->note)
                                        <div class="mt-2 rounded-lg bg-white/70 p-2 text-[10px] dark:bg-slate-950/40">
                                            {{ $log->note }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                            Chưa có lịch sử hiệu chỉnh.</div>
                    @endif
                </div>
            </section>

            <section class="app-card ui-reveal">
                <div class="app-card-header ui-reveal">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                        <x-icon name="info" class="text-[17px] text-slate-600 dark:text-slate-300" />
                        Thông tin lưu trữ
                    </h2>
                </div>

                <div class="app-card-body space-y-2 text-[11px] text-slate-600 dark:text-slate-300 ui-reveal">
                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>Kỳ thi</span>
                        <span
                            class="text-right font-bold text-slate-900 dark:text-slate-100">{{ $exam->subject_code }}</span>
                    </div>

                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>Mã đề đang chấm</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ $examCode->code }}</span>
                    </div>

                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>Mã đề AI đọc</span>
                        <span
                            class="font-bold {{ $hasExamCodeMismatch ? 'text-red-700 dark:text-red-300' : 'text-slate-900 dark:text-slate-100' }}">{{ $submission->detected_exam_code ?: '--' }}</span>
                    </div>

                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>STT</span>
                        <span
                            class="font-bold text-slate-900 dark:text-slate-100">{{ $submission->sheet_number ?: '--' }}</span>
                    </div>

                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>Tệp gốc</span>
                        <span
                            class="max-w-[150px] truncate text-right font-bold text-slate-900 dark:text-slate-100">{{ $submission->original_filename ?: '--' }}</span>
                    </div>

                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>Người chấm</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100">#{{ $submission->graded_by }}</span>
                    </div>

                    <div class="flex justify-between gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                        <span>Người hiệu chỉnh</span>
                        <span
                            class="font-bold text-slate-900 dark:text-slate-100">{{ optional($submission->reviewer)->name ?? ($submission->reviewed_by ? '#' . $submission->reviewed_by : '--') }}</span>
                    </div>

                    <div class="flex justify-between gap-2">
                        <span>Thời gian</span>
                        <span
                            class="text-right font-bold text-slate-900 dark:text-slate-100">{{ optional($submission->graded_at)->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </section>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const reviewSection = document.getElementById('review-section');
            const btnEnableReview = document.getElementById('btn-enable-review');
            const btnCancelReview = document.getElementById('btn-cancel-review');
            const btnSaveReview = document.getElementById('btn-save-review');
            const reviewNotePanel = document.getElementById('review-note-panel');
            const reviewNote = document.getElementById('review-note');

            if (!btnEnableReview || !btnSaveReview) {
                return;
            }

            const reviewInputs = Array.from(document.querySelectorAll('.review-answer-input'));
            const blankLabels = Array.from(document.querySelectorAll('.review-blank-label'));

            const studentCodeInput = document.getElementById('review-student-code');
            const detectedExamCodeInput = document.getElementById('review-detected-exam-code');
            const sheetNumberInput = document.getElementById('review-sheet-number');
            const examCodeSelect = document.getElementById('review-exam-code-id');

            const digitInputs = Array.from(document.querySelectorAll('.digit-bubble-input'));
            const digitClearButtons = Array.from(document.querySelectorAll('.digit-clear-btn'));

            const examCodeMap = {};

            if (examCodeSelect) {
                Array.from(examCodeSelect.options).forEach((option) => {
                    const code = String(option.dataset.code || '').trim();

                    if (code !== '') {
                        examCodeMap[code] = option.value;
                    }
                });
            }

            const originalCheckedValues = {};
            const originalMetaValues = {
                student_code: studentCodeInput ? studentCodeInput.value : '',
                detected_exam_code: detectedExamCodeInput ? detectedExamCodeInput.value : '',
                sheet_number: sheetNumberInput ? sheetNumberInput.value : '',
                exam_code_id: examCodeSelect ? examCodeSelect.value : '',
            };

            reviewInputs.forEach((input) => {
                if (input.checked) {
                    originalCheckedValues[input.name] = input.value;
                }
            });

            function setReviewMode(enabled) {
                reviewInputs.forEach((input) => {
                    input.disabled = !enabled;
                });

                digitInputs.forEach((input) => {
                    input.disabled = !enabled;
                });

                if (examCodeSelect) {
                    examCodeSelect.disabled = !enabled;
                }

                blankLabels.forEach((label) => {
                    if (enabled) {
                        label.classList.remove('hidden');
                        label.classList.add('inline-flex');
                    } else {
                        label.classList.add('hidden');
                        label.classList.remove('inline-flex');
                    }
                });

                if (reviewSection) {
                    reviewSection.classList.toggle('review-mode', enabled);
                }

                if (enabled) {
                    btnEnableReview.classList.add('hidden');
                    btnCancelReview.classList.remove('hidden');
                    btnCancelReview.classList.add('inline-flex');
                    btnSaveReview.classList.remove('hidden');
                    btnSaveReview.classList.add('inline-flex');
                    reviewNotePanel.classList.remove('hidden');
                } else {
                    btnEnableReview.classList.remove('hidden');
                    btnCancelReview.classList.add('hidden');
                    btnCancelReview.classList.remove('inline-flex');
                    btnSaveReview.classList.add('hidden');
                    btnSaveReview.classList.remove('inline-flex');
                    reviewNotePanel.classList.add('hidden');
                }
            }

            function readDigitField(fieldName) {
                const inputs = digitInputs.filter((input) => input.dataset.digitField === fieldName);

                if (inputs.length === 0) {
                    return '';
                }

                const maxCol = Math.max(...inputs.map((input) => Number(input.dataset.digitCol || 0)));
                const digits = [];

                for (let col = 0; col <= maxCol; col++) {
                    const checked = inputs.find((input) => {
                        return Number(input.dataset.digitCol || 0) === col && input.checked;
                    });

                    digits.push(checked ? checked.value : '');
                }

                return digits.join('').trim();
            }

            function updateDigitHiddenAndPreview(fieldName) {
                const value = readDigitField(fieldName);
                const hidden = document.querySelector(`[data-digit-hidden="${fieldName}"]`);
                const preview = document.querySelector(`[data-digit-preview="${fieldName}"]`);

                if (hidden) {
                    hidden.value = value;
                }

                if (preview) {
                    preview.textContent = value !== '' ? value : '--';
                }

                if (fieldName === 'detected_exam_code' && examCodeSelect) {
                    const matchedExamCodeId = examCodeMap[value] || '';

                    if (matchedExamCodeId !== '') {
                        examCodeSelect.value = matchedExamCodeId;
                    }
                }

                return value;
            }

            function updateAllDigitFields() {
                updateDigitHiddenAndPreview('student_code');
                updateDigitHiddenAndPreview('detected_exam_code');
                updateDigitHiddenAndPreview('sheet_number');
            }

            function restoreOriginalValues() {
                const groupedNames = new Set(reviewInputs.map((input) => input.name));

                groupedNames.forEach((name) => {
                    const groupInputs = reviewInputs.filter((input) => input.name === name);
                    const originalValue = originalCheckedValues[name] ?? '';

                    groupInputs.forEach((input) => {
                        input.checked = input.value === originalValue;
                    });
                });

                digitInputs.forEach((input) => {
                    const fieldName = input.dataset.digitField;
                    const col = Number(input.dataset.digitCol || 0);
                    const originalValue = String(originalMetaValues[fieldName] || '');
                    const originalDigit = originalValue[col] || '';

                    input.checked = originalDigit !== '' && input.value === originalDigit;
                });

                if (examCodeSelect) {
                    examCodeSelect.value = originalMetaValues.exam_code_id;
                }

                if (reviewNote) {
                    reviewNote.value = '';
                }

                updateAllDigitFields();
            }

            function collectAnswers() {
                const answers = {};

                for (let question = 1; question <= {{ $questionCount }}; question++) {
                    const name = `answers[${question}]`;
                    const checkedInput = reviewInputs.find((input) => input.name === name && input.checked);

                    answers[String(question)] = checkedInput ? checkedInput.value : '';
                }

                return answers;
            }

            function collectMeta() {
                updateAllDigitFields();

                const detectedExamCode = detectedExamCodeInput ? detectedExamCodeInput.value.trim() : '';
                let examCodeId = examCodeSelect ? examCodeSelect.value : '';

                if (detectedExamCode !== '' && examCodeMap[detectedExamCode]) {
                    examCodeId = examCodeMap[detectedExamCode];

                    if (examCodeSelect) {
                        examCodeSelect.value = examCodeId;
                    }
                }

                return {
                    student_code: studentCodeInput ? studentCodeInput.value.trim() : '',
                    detected_exam_code: detectedExamCode,
                    sheet_number: sheetNumberInput ? sheetNumberInput.value.trim() : '',
                    exam_code_id: examCodeId,
                };
            }

            digitInputs.forEach((input) => {
                input.addEventListener('change', () => {
                    updateDigitHiddenAndPreview(input.dataset.digitField);
                });
            });

            digitClearButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const fieldName = button.dataset.clearDigitField;

                    digitInputs
                        .filter((input) => input.dataset.digitField === fieldName)
                        .forEach((input) => {
                            input.checked = false;
                        });

                    updateDigitHiddenAndPreview(fieldName);
                });
            });

            if (btnEnableReview) {
                btnEnableReview.addEventListener('click', () => {
                    setReviewMode(true);

                    if (typeof showToast === 'function') {
                        showToast('Đã bật chỉnh sửa',
                            'Bạn có thể tick lại MSSV, mã đề, STT và đáp án từng câu.', 'info');
                    }
                });
            }

            if (btnCancelReview) {
                btnCancelReview.addEventListener('click', () => {
                    restoreOriginalValues();
                    setReviewMode(false);

                    if (typeof showToast === 'function') {
                        showToast('Đã hủy chỉnh sửa', 'Các thay đổi chưa lưu đã được hoàn tác.', 'info');
                    }
                });
            }

            if (btnSaveReview) {
                btnSaveReview.addEventListener('click', async () => {
                    const answers = collectAnswers();
                    const meta = collectMeta();
                    const note = reviewNote ? reviewNote.value.trim() : '';

                    if (!meta.student_code) {
                        if (typeof showToast === 'function') {
                            showToast('Thiếu MSSV', 'Vui lòng tick mã số sinh viên trước khi lưu.',
                                'error');
                        }
                        return;
                    }

                    if (!meta.exam_code_id) {
                        if (typeof showToast === 'function') {
                            showToast('Thiếu mã đề chấm', 'Vui lòng chọn mã đề dùng để chấm.', 'error');
                        }
                        return;
                    }

                    btnSaveReview.disabled = true;
                    btnSaveReview.classList.add('opacity-60', 'cursor-not-allowed');

                    try {
                        const response = await fetch(@json(route('teacher.grading.review', $submission)), {
                            method: 'PUT',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                ...meta,
                                answers,
                                note,
                                review_note: note,
                            }),
                        });

                        const result = await response.json();

                        if (!response.ok || result.status !== 'success') {
                            if (typeof showToast === 'function') {
                                showToast('Không thể lưu', result.message || 'Lưu hiệu chỉnh thất bại.',
                                    'error');
                            }

                            return;
                        }

                        if (typeof showToast === 'function') {
                            showToast('Đã lưu hiệu chỉnh', result.message ||
                                'Đã cập nhật thông tin, điểm và lịch sử chỉnh sửa.', 'success');
                        }

                        setTimeout(() => {
                            window.location.reload();
                        }, 900);
                    } catch (error) {
                        if (typeof showToast === 'function') {
                            showToast('Lỗi kết nối', 'Không thể gửi dữ liệu hiệu chỉnh.', 'error');
                        }
                    } finally {
                        btnSaveReview.disabled = false;
                        btnSaveReview.classList.remove('opacity-60', 'cursor-not-allowed');
                    }
                });
            }

            updateAllDigitFields();
            setReviewMode(false);
        });
    </script>

    @if ($canUploadSubmission)
        {{-- Modal chấm lại bài bằng ảnh mới --}}
        <div id="regrade-modal" class="fixed inset-0 z-[9997] hidden items-center justify-center bg-slate-900/50 px-4">
            <div
                class="w-full max-w-[520px] rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                    <div class="min-w-0">
                        <h3 class="flex items-center gap-2 text-[14px] font-bold text-amber-700 dark:text-amber-300">
                            <x-icon name="restart_alt" class="text-[17px]" />
                            Chấm lại bài thi
                        </h3>
                        <p class="mt-1 truncate text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $submission->original_filename ?: $submission->student_code }}
                        </p>
                    </div>

                    <button type="button"
                        class="js-regrade-close flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <x-icon name="close" class="text-[17px]" />
                    </button>
                </div>

                <div class="space-y-3 p-4">
                    <div
                        class="rounded-lg border border-amber-200 bg-amber-50 p-2 text-[11px] leading-5 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        <span class="font-bold">Lưu ý: </span>Chọn ảnh mới để chấm lại. Bản chấm hiện tại (kể cả lịch sử
                        hiệu chỉnh) sẽ được thay thế bằng kết quả mới.
                    </div>

                    <form id="regrade-form">
                        <label
                            class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Chọn ảnh mới để chấm lại
                        </label>
                        <input id="regrade-image" name="image" type="file"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="app-input">

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" class="js-regrade-close app-btn-secondary ui-hover-lift">
                                Đóng
                            </button>

                            <button type="submit" id="btn-submit-regrade-detail" class="app-btn-primary ui-hover-lift">
                                <x-icon name="restart_alt" class="text-[15px]" />
                                Chấm lại ảnh này
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('regrade-modal');
                const openBtn = document.getElementById('btn-open-regrade');
                const closeBtns = Array.from(document.querySelectorAll('.js-regrade-close'));
                const form = document.getElementById('regrade-form');
                const imageInput = document.getElementById('regrade-image');
                const submitBtn = document.getElementById('btn-submit-regrade-detail');

                const regradeUrl = @json(route('teacher.grading.regrade', $submission));
                const showUrlTemplate = @json(route('teacher.grading.show', ['submission' => '__ID__']));
                const backToGradingUrl = @json($backToGradingUrl);

                if (!modal || !openBtn) {
                    return;
                }

                function openModal() {
                    if (form) form.reset();
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }

                function closeModal() {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }

                openBtn.addEventListener('click', openModal);
                closeBtns.forEach((btn) => btn.addEventListener('click', closeModal));
                modal.addEventListener('click', (event) => {
                    if (event.target === modal) closeModal();
                });

                if (form) {
                    form.addEventListener('submit', async (event) => {
                        event.preventDefault();

                        if (!imageInput || !imageInput.files || imageInput.files.length === 0) {
                            if (typeof showToast === 'function') {
                                showToast('Thiếu ảnh', 'Vui lòng chọn ảnh mới để chấm lại.', 'warning');
                            }
                            return;
                        }

                        const fd = new FormData();
                        fd.append('image', imageInput.files[0]);

                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-60', 'cursor-not-allowed');

                        closeModal();
                        window.aiProgress?.start({
                            title: 'Đang chấm lại',
                            subtitle: 'AI đang chấm lại ảnh phiếu mới.',
                            status: 'Đang gửi ảnh sang AI Server...',
                            icon: 'restart_alt',
                        });

                        try {
                            const res = await fetch(window.sameOriginUrl(regradeUrl), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': @json(csrf_token()),
                                    'Accept': 'application/json',
                                },
                                body: fd,
                            });
                            const data = await window.readJsonResponse(res);

                            if (res.ok && data.status === 'success') {
                                window.aiProgress?.finish('Đã chấm lại thành công!');
                                if (typeof showToast === 'function') {
                                    showToast('Đã chấm lại', data.message || 'Đã chấm lại ảnh thành công.',
                                        'success');
                                }

                                const newId = data.submission?.id;
                                setTimeout(() => {
                                    // Bản ghi cũ đã bị thay bằng bản mới (id khác) -> mở bài mới, hoặc quay về danh sách.
                                    window.location.href = newId ?
                                        showUrlTemplate.replace('__ID__', newId) :
                                        backToGradingUrl;
                                }, 1200);
                            } else {
                                window.aiProgress?.fail(data.message || 'Vẫn không chấm được ảnh này.');
                                if (typeof showToast === 'function') {
                                    showToast('Chấm lại thất bại', data.message ||
                                        'Ảnh mới vẫn không chấm được. Vui lòng thử ảnh rõ hơn.', 'error',
                                        8000);
                                }

                                // Bài cũ đã bị xoá/thay thế -> quay về danh sách để tránh trang 404.
                                setTimeout(() => {
                                    window.location.href = backToGradingUrl;
                                }, 1600);
                            }
                        } catch (error) {
                            const detail = error?.message || 'Không thể kết nối tới máy chủ.';
                            window.aiProgress?.fail(detail);
                            if (typeof showToast === 'function') {
                                showToast('Chấm lại thất bại', detail, 'error', 8000);
                            }
                        } finally {
                            submitBtn.disabled = false;
                            submitBtn.classList.remove('opacity-60', 'cursor-not-allowed');
                        }
                    });
                }
            });
        </script>
    @endif
@endsection

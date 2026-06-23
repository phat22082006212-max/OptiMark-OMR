@extends('layouts.app')

@section('page_title', 'Chi tiết kết quả')

@section('content')
    @php
        $exam = $submission->exam;
        $group = $submission->examGroup;
        $examCode = $submission->examCode;

        $normalizeArray = function ($value) {
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                return is_array($decoded) ? $decoded : [];
            }

            return is_array($value) ? $value : [];
        };

        $details = $normalizeArray($submission->result_details ?? []);
        $warnings = $normalizeArray($submission->warnings ?? []);
        $aiAnswers = $normalizeArray($submission->answers ?? []);
        $finalAnswers = $normalizeArray($submission->final_answers ?? []);
        $manualOverrides = $normalizeArray($submission->manual_overrides ?? []);

        $detailsByQuestion = [];

        foreach ($details as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            $questionKey = (string) ($item['question_number'] ?? $item['question'] ?? (is_int($index) ? $index + 1 : $index));
            $detailsByQuestion[$questionKey] = $item;
        }

        $multipleWarningsByQuestion = collect($warnings)
            ->filter(fn($warning) => is_array($warning) && ($warning['type'] ?? '') === 'multiple' && isset($warning['question']))
            ->keyBy(fn($warning) => (string) $warning['question']);

        $questionCount = (int) $submission->total_questions;

        if ($questionCount <= 0) {
            $knownQuestions = collect(array_keys($detailsByQuestion))
                ->merge(array_keys($aiAnswers))
                ->merge(array_keys($finalAnswers))
                ->map(fn($value) => (int) $value)
                ->filter(fn($value) => $value > 0);

            $questionCount = (int) ($knownQuestions->max() ?: 0);
        }

        $statusMap = [
            'correct' => [
                'label' => 'Đúng',
                'class' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                'dot' => 'bg-emerald-500',
            ],
            'wrong' => [
                'label' => 'Sai',
                'class' => 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
                'dot' => 'bg-red-500',
            ],
            'blank' => [
                'label' => 'Trống',
                'class' => 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                'dot' => 'bg-slate-400',
            ],
            'multiple' => [
                'label' => 'Tô đôi',
                'class' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                'dot' => 'bg-amber-500',
            ],
        ];

        $answerRows = [];

        for ($questionNumber = 1; $questionNumber <= $questionCount; $questionNumber++) {
            $key = (string) $questionNumber;
            $item = $detailsByQuestion[$key] ?? [];

            $correctOption = strtoupper(trim((string) ($item['correct_option'] ?? '')));
            $studentOption = strtoupper(trim((string) (
                $item['student_option']
                    ?? $item['student_answer']
                    ?? $finalAnswers[$key]
                    ?? $finalAnswers[$questionNumber]
                    ?? $aiAnswers[$key]
                    ?? $aiAnswers[$questionNumber]
                    ?? ''
            )));
            $statusFromDetails = strtolower(trim((string) ($item['status'] ?? '')));
            $hasClearDetailStatus = in_array($statusFromDetails, ['correct', 'wrong', 'blank', 'multiple'], true);
            $hasManualOverride = array_key_exists($key, $manualOverrides) || array_key_exists($questionNumber, $manualOverrides);

            $multipleOptions = [];
            $multipleWarning = $multipleWarningsByQuestion->get($key);
            $canUseMultipleWarning = !$hasManualOverride && (!$hasClearDetailStatus || $statusFromDetails === 'multiple');

            if ($canUseMultipleWarning && is_array($multipleWarning) && isset($multipleWarning['options']) && is_array($multipleWarning['options'])) {
                $multipleOptions = collect($multipleWarning['options'])
                    ->map(fn($value) => strtoupper(trim((string) $value)))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }

            $isMultiple = count($multipleOptions) >= 2;
            $status = $hasClearDetailStatus ? $statusFromDetails : 'blank';

            if ($hasClearDetailStatus) {
                $status = $statusFromDetails;
            } elseif ($isMultiple) {
                $status = 'multiple';
            } elseif ($studentOption === '') {
                $status = 'blank';
            } elseif ($correctOption !== '' && $studentOption === $correctOption) {
                $status = 'correct';
            } elseif ($correctOption !== '') {
                $status = 'wrong';
            } elseif (!array_key_exists($status, $statusMap)) {
                $status = 'blank';
            }

            $answerRows[] = [
                'number' => $questionNumber,
                'student' => ($status === 'multiple' && $isMultiple) ? implode(', ', $multipleOptions) : ($studentOption ?: '--'),
                'correct' => $correctOption ?: '--',
                'status' => $status,
            ];
        }

        $originalArtifact = $submission->artifacts->firstWhere('artifact_type', 'original');
        $annotatedArtifact = $submission->artifacts->firstWhere('artifact_type', 'annotated');

        $originalImagePath = $submission->original_image_path ?: optional($originalArtifact)->file_path;
        $annotatedImagePath = $submission->annotated_image_path ?: optional($annotatedArtifact)->file_path;

        $originalImageUrl = $originalImagePath ? asset('storage/' . ltrim($originalImagePath, '/')) : null;
        $annotatedImageUrl = $annotatedImagePath ? asset('storage/' . ltrim($annotatedImagePath, '/')) : null;

        $imageCards = [
            [
                'title' => 'Ảnh trước khi chấm',
                'icon' => 'image',
                'url' => $originalImageUrl,
                'filename' => $submission->original_filename ?: basename((string) $originalImagePath),
            ],
            [
                'title' => 'Ảnh sau khi chấm',
                'icon' => 'fact_check',
                'url' => $annotatedImageUrl,
                'filename' => basename((string) $annotatedImagePath),
            ],
        ];

        $submissionStatusLabel = match ($submission->status) {
            'graded' => 'Đã chấm',
            'warning' => 'Có cảnh báo',
            'manual_review' => 'Cần kiểm tra',
            'reviewed' => 'Đã hiệu chỉnh',
            default => $submission->status ?: '--',
        };
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Student Dashboard',
                'url' => route('student.dashboard'),
                'icon' => 'school',
            ],
            [
                'label' => 'Kết quả',
                'url' => route('student.results.index'),
            ],
            [
                'label' => $exam?->subject_code ?: 'Chi tiết',
            ],
        ]" />

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-[2px] border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-[10px] font-bold text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
                                {{ $exam?->subject_code ?: '--' }}
                            </span>
                            <span class="inline-flex items-center rounded-[2px] border border-blue-200 bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300">
                                Mã đề {{ $examCode?->code ?: '--' }}
                            </span>
                            <span class="inline-flex items-center rounded-[2px] border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Đã công bố
                            </span>
                            <span class="inline-flex items-center rounded-[2px] border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                Trạng thái: {{ $submissionStatusLabel }}
                            </span>
                        </div>

                        <h1 class="truncate text-[18px] font-extrabold text-slate-900 dark:text-slate-100">
                            Chi tiết bài thi
                        </h1>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $exam?->subject_name ?: '--' }} · Nhóm {{ $group?->group_name ?: '--' }} · MSSV {{ $submission->student_code ?: '--' }}
                        </p>
                    </div>

                    <a href="{{ route('student.results.index') }}" class="app-btn-secondary">
                        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                        Quay lại
                    </a>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_240px]">
            <div class="app-card p-4">
                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Học phần</div>
                        <div class="mt-1 truncate text-[12px] font-bold text-slate-900 dark:text-slate-100">{{ $exam?->subject_name ?: '--' }}</div>
                        <div class="mt-1 font-mono text-[10px] font-bold text-blue-700 dark:text-blue-300">{{ $exam?->subject_code ?: '--' }}</div>
                    </div>
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Nhóm thi</div>
                        <div class="mt-1 text-[12px] font-bold text-slate-900 dark:text-slate-100">{{ $group?->group_name ?: '--' }}</div>
                    </div>
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Mã đề</div>
                        <div class="mt-1 font-mono text-[12px] font-bold text-slate-900 dark:text-slate-100">{{ $examCode?->code ?: '--' }}</div>
                    </div>
                    <div class="rounded-[2px] bg-slate-50 px-3 py-2 dark:bg-slate-950">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Thời gian chấm</div>
                        <div class="mt-1 text-[12px] font-bold text-slate-900 dark:text-slate-100">{{ optional($submission->graded_at)->format('d/m/Y H:i') ?: '--' }}</div>
                    </div>
                </div>
            </div>

            <div class="rounded-[2px] border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950/40">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">
                    <span class="material-symbols-outlined text-[16px]">military_tech</span>
                    Điểm tổng
                </div>
                <div class="mt-2 text-[34px] font-extrabold leading-none text-emerald-700 dark:text-emerald-300">
                    {{ $submission->score !== null ? number_format((float) $submission->score, 2) : '--' }}
                </div>
                <div class="mt-2 text-[11px] text-emerald-700/80 dark:text-emerald-200/80">
                    {{ $submission->total_questions ?? $questionCount }} câu hỏi
                </div>
            </div>
        </section>

        <section class="grid grid-cols-2 gap-2 md:grid-cols-4">
            <div class="rounded-[2px] border border-emerald-200 bg-white p-3 dark:border-emerald-900 dark:bg-slate-900">
                <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Đúng</div>
                <div class="mt-1 text-[20px] font-extrabold text-emerald-700 dark:text-emerald-300">{{ $submission->correct_count ?? 0 }}</div>
            </div>
            <div class="rounded-[2px] border border-red-200 bg-white p-3 dark:border-red-900 dark:bg-slate-900">
                <div class="text-[10px] font-bold uppercase text-red-700 dark:text-red-300">Sai</div>
                <div class="mt-1 text-[20px] font-extrabold text-red-700 dark:text-red-300">{{ $submission->wrong_count ?? 0 }}</div>
            </div>
            <div class="rounded-[2px] border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Trống</div>
                <div class="mt-1 text-[20px] font-extrabold text-slate-700 dark:text-slate-200">{{ $submission->blank_count ?? 0 }}</div>
            </div>
            <div class="rounded-[2px] border border-amber-200 bg-white p-3 dark:border-amber-900 dark:bg-slate-900">
                <div class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">Tô đôi</div>
                <div class="mt-1 text-[20px] font-extrabold text-amber-700 dark:text-amber-300">{{ $submission->multiple_count ?? 0 }}</div>
            </div>
        </section>

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                    <span class="material-symbols-outlined text-[17px] text-blue-700 dark:text-blue-300">rule</span>
                    Chi tiết từng câu
                </h2>
            </div>

            <div class="app-card-body">
                @if (count($answerRows) > 0)
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($answerRows as $row)
                            @php
                                $status = $statusMap[$row['status']] ?? $statusMap['blank'];
                            @endphp
                            <div class="rounded-[2px] border p-3 {{ $status['class'] }}">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 text-[12px] font-extrabold">
                                        <span class="h-2 w-2 rounded-full {{ $status['dot'] }}"></span>
                                        Câu {{ $row['number'] }}
                                    </div>
                                    <span class="rounded-[2px] bg-white/70 px-2 py-0.5 text-[10px] font-bold dark:bg-slate-950/50">
                                        {{ $status['label'] }}
                                    </span>
                                </div>
                                <div class="mt-3 grid grid-cols-2 gap-2 text-[11px]">
                                    <div>
                                        <div class="text-[10px] font-bold uppercase opacity-70">Bài làm</div>
                                        <div class="mt-1 font-mono text-[13px] font-extrabold">{{ $row['student'] }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-bold uppercase opacity-70">Đáp án đúng</div>
                                        <div class="mt-1 font-mono text-[13px] font-extrabold">{{ $row['correct'] }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-[2px] border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                        Chưa có dữ liệu chi tiết từng câu.
                    </div>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            @foreach ($imageCards as $card)
                <div class="app-card ui-reveal">
                    <div class="app-card-header">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="flex items-center gap-2 text-[14px] font-bold text-slate-900 dark:text-slate-100">
                                <span class="material-symbols-outlined text-[17px] text-slate-600 dark:text-slate-300">{{ $card['icon'] }}</span>
                                {{ $card['title'] }}
                            </h2>
                            @if ($card['url'])
                                <a href="{{ $card['url'] }}" target="_blank" rel="noopener" class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-300 bg-white px-2 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                    <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                                    Mở ảnh
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="app-card-body">
                        @if ($card['url'])
                            <a href="{{ $card['url'] }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-[2px] border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                                <img src="{{ $card['url'] }}" alt="{{ $card['title'] }}" class="max-h-[520px] w-full object-contain">
                            </a>
                            <div class="mt-2 truncate text-[10px] text-slate-500 dark:text-slate-400">
                                {{ $card['filename'] ?: 'Ảnh bài thi' }}
                            </div>
                        @else
                            <div class="flex min-h-[180px] items-center justify-center rounded-[2px] border border-dashed border-slate-300 bg-slate-50 text-[12px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-400">
                                Chưa có ảnh
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
    </div>
@endsection

<?php

namespace App\Http\Controllers\Teacher;

use App\Support\StudentCodeHelper;
use App\Support\SystemLogWriter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\GradeSubmissionRequest;
use App\Http\Requests\Teacher\ReviewSubmissionRequest;
use App\Models\Exam;
use App\Models\ExamCode;
use App\Models\ExamGroup;
use App\Models\Submission;
use App\Models\SubmissionArtifact;
use App\Models\SubmissionBatch;
use App\Models\SubmissionReviewLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Support\ExamStatusUpdater;
use App\Models\SchoolStudent;
use App\Models\SystemSetting;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensurePermission($request, 'submission.upload');

        $exams = Exam::query()
            ->where('teacher_id', $request->user()->id)
            ->with(['examCodes' => function ($query) {
                $query->orderBy('code');
            }, 'examGroups' => function ($query) {
                $query->with('examCode')->orderBy('group_name');
            }])
            ->latest()
            ->get();

        $batches = SubmissionBatch::query()
            ->where('teacher_id', $request->user()->id)
            ->with(['exam', 'examCode', 'examGroup'])
            ->latest()
            ->limit(10)
            ->get();

        $submissionsQuery = Submission::query()
            ->whereHas('exam', function ($query) use ($request) {
                $query->where('teacher_id', $request->user()->id);
            })
            ->with(['exam', 'examCode', 'examGroup', 'batch']);

        if ($request->filled('exam_id')) {
            $submissionsQuery->where('exam_id', $request->integer('exam_id'));
        }

        if ($request->filled('exam_code_id')) {
            $submissionsQuery->where('exam_code_id', $request->integer('exam_code_id'));
        }

        if ($request->filled('exam_group_id')) {
            $submissionsQuery->where('exam_group_id', $request->integer('exam_group_id'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'needs_review') {
                $submissionsQuery->whereIn('status', ['warning', 'manual_review']);
            } else {
                $submissionsQuery->where('status', $request->input('status'));
            }
        }

        if ($request->filled('batch_id')) {
            $submissionsQuery->where('submission_batch_id', $request->integer('batch_id'));
        }

        if ($request->filled('student_code')) {
            $keyword = trim((string) $request->input('student_code'));
            $keywordMatchKey = StudentCodeHelper::matchKey($keyword);

            $submissionsQuery->where(function ($query) use ($keyword, $keywordMatchKey) {
                $query->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%')
                    ->orWhere('original_filename', 'like', '%' . $keyword . '%')
                    ->orWhere('detected_exam_code', 'like', '%' . $keyword . '%');

                if ($keywordMatchKey !== '') {
                    $query->orWhere('student_code', 'like', '%' . $keywordMatchKey . '%')
                        ->orWhere('student_code_key', 'like', '%' . $keywordMatchKey . '%');
                }
            });
        }

        $submissions = $submissionsQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('teacher.grading.index', compact('exams', 'submissions', 'batches'));
    }

    public function store(GradeSubmissionRequest $request): JsonResponse
    {
        $examGroup = null;

        if ($request->filled('exam_group_id')) {
            $examGroup = ExamGroup::query()
                ->with(['exam', 'examCode.answerKeys'])
                ->findOrFail($request->validated('exam_group_id'));

            if ((int) $examGroup->exam->teacher_id !== (int) $request->user()->id) {
                abort(403, 'Bạn không có quyền chấm bài cho nhóm thi này.');
            }

            if (!$examGroup->examCode) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Nhóm thi này chưa gắn mã đề nên chưa thể chấm bài.',
                ], 422);
            }

            $examCode = $examGroup->examCode;
        } else {
            $examCode = ExamCode::query()
                ->with(['exam', 'answerKeys'])
                ->findOrFail($request->validated('exam_code_id'));

            $this->ensureOwner($request, $examCode);
        }

        if ((int) $examCode->exam_id !== (int) $examGroup?->exam_id && $examGroup !== null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Mã đề không thuộc kỳ thi của nhóm thi.',
            ], 422);
        }

        $exam = $examCode->exam;
        $uploadedImages = $this->getUploadedImages($request);

        $maxUploadMb = max(1, (int) SystemSetting::getValue('omr_max_upload_mb', 10));
        $storeOriginalImage = SystemSetting::boolValue('omr_store_original_image', true);
        $storeAnnotatedImage = SystemSetting::boolValue('omr_store_annotated_image', true);

        if (count($uploadedImages) === 0) {

            $invalidSizeFiles = collect($uploadedImages)
                ->filter(fn($file) => $file->getSize() > ($maxUploadMb * 1024 * 1024))
                ->map(fn($file) => $file->getClientOriginalName())
                ->values()
                ->toArray();

            if (count($invalidSizeFiles) > 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Có file vượt quá dung lượng tối đa ' . $maxUploadMb . 'MB: ' . implode(', ', $invalidSizeFiles),
                ], 422);
            }
            SystemLogWriter::write(
                'grading',
                'batch_failed',
                "Không thể chấm bài cho mã đề {$examCode->code}: chưa chọn ảnh phiếu trả lời.",
                $examCode,
                [],
                [
                    'reason' => 'no_uploaded_images',
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                ]
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Vui lòng chọn ít nhất một ảnh phiếu trả lời.',
            ], 422);
        }

        $answerKeys = $examCode->answerKeys()
            ->orderBy('question_number')
            ->pluck('correct_option', 'question_number')
            ->toArray();

        if (count($answerKeys) !== (int) $exam->question_count) {
            SystemLogWriter::write(
                'grading',
                'batch_failed',
                "Không thể chấm bài cho mã đề {$examCode->code}: chưa nhập đủ đáp án đúng.",
                $examCode,
                [],
                [
                    'reason' => 'incomplete_answer_key',
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'answer_key_count' => count($answerKeys),
                    'question_count' => (int) $exam->question_count,
                ]
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Mã đề này chưa nhập đủ đáp án đúng nên chưa thể chấm bài.',
            ], 422);
        }

        $aiUrl = rtrim(config('services.omr_ai.url'), '/');

        if (!$aiUrl) {
            SystemLogWriter::write(
                'grading',
                'batch_failed',
                "Không thể chấm bài cho mã đề {$examCode->code}: chưa cấu hình AI Server.",
                $examCode,
                [],
                [
                    'reason' => 'missing_ai_server_url',
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                ]
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Chưa cấu hình địa chỉ AI Server.',
            ], 500);
        }

        $batchTitle = trim((string) $request->input('batch_title', ''));

        if ($batchTitle === '') {
            $batchTitle = 'Đợt chấm ' . now()->format('d/m/Y H:i');
        }

        $batch = SubmissionBatch::create([
            'exam_id' => $exam->id,
            'exam_code_id' => $examCode->id,
            'exam_group_id' => $examGroup?->id,
            'teacher_id' => $request->user()->id,
            'title' => $batchTitle,
            'note' => $request->input('note'),
            'total_files' => count($uploadedImages),
            'processed_files' => 0,
            'success_files' => 0,
            'warning_files' => 0,
            'error_files' => 0,
            'status' => 'processing',
            'started_at' => now(),
        ]);

        $createdSubmissions = [];
        $errors = [];

        foreach ($uploadedImages as $index => $file) {
            $originalImagePath = null;
            $annotatedImagePath = null;

            try {
                $originalImagePath = $storeOriginalImage
                    ? $this->storeOriginalImage($file, $batch, $index)
                    : null;

                $response = Http::timeout(120)
                    ->attach(
                        'image',
                        file_get_contents($file->getRealPath()),
                        $file->getClientOriginalName()
                    )
                    ->post($aiUrl . '/api/grade-omr', [
                        'exam_id' => $exam->id,
                        'exam_code' => $examCode->code,
                        'question_count' => $exam->question_count,
                        'answer_key' => json_encode($answerKeys, JSON_UNESCAPED_UNICODE),
                    ]);

                if (!$response->successful()) {
                    $errorPayload = $response->json();

                    $errors[] = [
                        'filename' => $file->getClientOriginalName(),
                        'message' => $errorPayload['message']
                            ?? $errorPayload['detail']
                            ?? 'AI Server xử lý thất bại.',
                        'status_code' => $response->status(),
                    ];

                    $batch->increment('processed_files');
                    $batch->increment('error_files');

                    continue;
                }

                $payload = $response->json();

                if (($payload['status'] ?? 'error') !== 'success') {
                    $errors[] = [
                        'filename' => $file->getClientOriginalName(),
                        'message' => $payload['message'] ?? 'AI không thể chấm phiếu này.',
                    ];

                    $batch->increment('processed_files');
                    $batch->increment('error_files');

                    continue;
                }

                $annotatedImagePath = $storeAnnotatedImage
                    ? $this->storeBase64Image(
                        $payload['artifacts']['annotated_image_base64'] ?? null,
                        $batch,
                        $index,
                        'annotated'
                    )
                    : null;

                $studentCode = trim((string) ($payload['student_code'] ?? ''));
                $answers = $payload['answers'] ?? [];
                $warnings = $payload['warnings'] ?? [];
                $detectedExamCode = trim((string) ($payload['detected_exam_code'] ?? $payload['exam_code'] ?? ''));
                $sheetNumber = trim((string) ($payload['sheet_number'] ?? ''));

                if (!is_array($answers)) {
                    $answers = [];
                }

                if (!is_array($warnings)) {
                    $warnings = [];
                }

                if ($studentCode === '') {
                    $studentCode = 'UNKNOWN_' . now()->format('YmdHis') . '_' . ($index + 1);

                    $alreadyHasMissingStudentCodeWarning = collect($warnings)
                        ->contains(fn($warning) => ($warning['type'] ?? '') === 'missing_student_code');

                    if (!$alreadyHasMissingStudentCodeWarning) {
                        $warnings[] = [
                            'type' => 'missing_student_code',
                            'message' => 'AI chưa đọc được mã sinh viên. Hệ thống tạm lưu mã UNKNOWN.',
                        ];
                    }
                }

                if ($detectedExamCode !== '' && $detectedExamCode !== (string) $examCode->code) {
                    $alreadyHasMismatchWarning = collect($warnings)
                        ->contains(fn($warning) => ($warning['type'] ?? '') === 'exam_code_mismatch');

                    if (!$alreadyHasMismatchWarning) {
                        $warnings[] = [
                            'type' => 'exam_code_mismatch',
                            'selected_exam_code' => (string) $examCode->code,
                            'detected_exam_code' => $detectedExamCode,
                            'message' => "Mã đề AI đọc được là {$detectedExamCode}, khác mã đề đang chọn là {$examCode->code}. Bài vẫn được chấm theo mã đề đã chọn, cần kiểm tra lại.",
                        ];
                    }
                }

                $studentCodeKey = $studentCode !== ''
                    ? StudentCodeHelper::matchKey($studentCode)
                    : '';

                $matchedStudent = null;

                if ($studentCodeKey !== '' && !str_starts_with($studentCode, 'UNKNOWN_')) {
                    $matchedStudent = SchoolStudent::query()
                        ->where('student_code_key', $studentCodeKey)
                        ->first();
                }

                $studentNameFromAi = trim((string) ($payload['student_name'] ?? ''));
                $studentNameFromSchool = trim((string) ($matchedStudent?->full_name ?? ''));

                $studentName = $studentNameFromSchool !== ''
                    ? $studentNameFromSchool
                    : ($studentNameFromAi !== '' ? $studentNameFromAi : null);

                $multipleQuestionNumbers = collect($warnings)
                    ->filter(fn($warning) => is_array($warning) && ($warning['type'] ?? '') === 'multiple')
                    ->pluck('question')
                    ->filter()
                    ->map(fn($question) => (int) $question)
                    ->unique()
                    ->values()
                    ->toArray();

                $gradeResult = $this->calculateScore(
                    answerKeys: $answerKeys,
                    studentAnswers: $answers,
                    questionCount: (int) $exam->question_count,
                    multipleQuestionNumbers: $multipleQuestionNumbers,
                    scoreScale: (float) ($exam->score_scale ?: SystemSetting::getValue('omr_default_score_scale', 10))
                );

                $multipleCount = count($multipleQuestionNumbers);

                $hasExamCodeMismatch = collect($warnings)
                    ->contains(fn($warning) => is_array($warning) && ($warning['type'] ?? '') === 'exam_code_mismatch');

                $hasMissingStudentCode = collect($warnings)
                    ->contains(fn($warning) => is_array($warning) && ($warning['type'] ?? '') === 'missing_student_code');

                $status = match (true) {
                    $hasExamCodeMismatch || $hasMissingStudentCode => 'manual_review',
                    count($warnings) > 0 || $multipleCount > 0 => 'warning',
                    default => 'graded',
                };

                $submission = DB::transaction(function () use (
                    $request,
                    $batch,
                    $exam,
                    $examCode,
                    $examGroup,
                    $studentCode,
                    $studentCodeKey,
                    $studentName,
                    $answers,
                    $warnings,
                    $gradeResult,
                    $payload,
                    $file,
                    $originalImagePath,
                    $annotatedImagePath,
                    $multipleCount,
                    $status,
                    $detectedExamCode,
                    $sheetNumber,
                ) {
                    $submission = Submission::create([
                        'submission_batch_id' => $batch->id,
                        'exam_id' => $exam->id,
                        'exam_code_id' => $examCode->id,
                        'exam_group_id' => $examGroup?->id,
                        'teacher_id' => $request->user()->id,

                        'student_code' => $studentCode,
                        'student_code_key' => $studentCodeKey !== '' ? $studentCodeKey : null,
                        'student_name' => $studentName,
                        'sheet_number' => $sheetNumber !== '' ? $sheetNumber : null,
                        'detected_exam_code' => $detectedExamCode !== '' ? $detectedExamCode : null,

                        'original_filename' => $file->getClientOriginalName(),
                        'original_image_path' => $originalImagePath,
                        'aligned_image_path' => null,
                        'annotated_image_path' => $annotatedImagePath,

                        'total_questions' => $gradeResult['total_questions'],
                        'correct_count' => $gradeResult['correct_count'],
                        'wrong_count' => $gradeResult['wrong_count'],
                        'blank_count' => $gradeResult['blank_count'],
                        'multiple_count' => $multipleCount,

                        'score' => $gradeResult['score'],
                        'status' => $status,

                        'answers' => $answers,
                        'final_answers' => null,
                        'manual_overrides' => null,
                        'result_details' => $gradeResult['details'],
                        'warnings' => $warnings,

                        'graded_by' => $request->user()->id,
                        'graded_at' => now(),
                    ]);

                    if ($originalImagePath !== null) {
                        SubmissionArtifact::create([
                            'submission_id' => $submission->id,
                            'artifact_type' => 'original',
                            'file_path' => $originalImagePath,
                            'sort_order' => 1,
                            'meta' => [
                                'original_filename' => $file->getClientOriginalName(),
                                'mime_type' => $file->getClientMimeType(),
                                'size' => $file->getSize(),
                            ],
                        ]);
                    }

                    if ($annotatedImagePath !== null) {
                        SubmissionArtifact::create([
                            'submission_id' => $submission->id,
                            'artifact_type' => 'annotated',
                            'file_path' => $annotatedImagePath,
                            'sort_order' => 2,
                            'meta' => [
                                'source' => 'ai_server',
                                'type' => $payload['artifacts']['annotated_type'] ?? 'aligned_full_paper',
                            ],
                        ]);
                    }

                    return $submission;
                });

                $createdSubmissions[] = [
                    'id' => $submission->id,
                    'student_code' => $submission->student_code,
                    'detected_exam_code' => $submission->detected_exam_code,
                    'sheet_number' => $submission->sheet_number,
                    'score' => $submission->score,
                    'correct_count' => $submission->correct_count,
                    'wrong_count' => $submission->wrong_count,
                    'blank_count' => $submission->blank_count,
                    'multiple_count' => $submission->multiple_count,
                    'status' => $submission->status,
                    'original_filename' => $submission->original_filename,
                    'original_image_url' => $submission->original_image_path
                        ? asset('storage/' . ltrim($submission->original_image_path, '/'))
                        : null,
                    'annotated_image_url' => $submission->annotated_image_path
                        ? asset('storage/' . ltrim($submission->annotated_image_path, '/'))
                        : null,
                ];

                $batch->increment('processed_files');

                if ($status === 'graded') {
                    $batch->increment('success_files');
                } elseif ($status === 'warning' || $status === 'manual_review') {
                    $batch->increment('warning_files');
                } else {
                    $batch->increment('error_files');
                }
            } catch (\Throwable $e) {
                $errors[] = [
                    'filename' => $file->getClientOriginalName(),
                    'message' => $e->getMessage(),
                ];

                $batch->increment('processed_files');
                $batch->increment('error_files');
            }
        }

        $batch->refresh();

        $finalStatus = match (true) {
            $batch->error_files > 0 && $batch->success_files === 0 && $batch->warning_files === 0 => 'failed',
            $batch->warning_files > 0 || $batch->error_files > 0 => 'completed_with_warning',
            default => 'completed',
        };

        $batch->update([
            'status' => $finalStatus,
            'finished_at' => now(),
        ]);

        SystemLogWriter::write(
            'grading',
            'batch_grade',
            "Chấm bài đợt {$batch->title}: {$batch->processed_files}/{$batch->total_files} ảnh đã xử lý.",
            $batch,
            [],
            [
                'exam_id' => $exam->id,
                'exam_code_id' => $examCode->id,
                'exam_group_id' => $examGroup?->id,
                'exam_code' => $examCode->code,
                'batch_id' => $batch->id,
                'batch_title' => $batch->title,
                'total_files' => $batch->total_files,
                'processed_files' => $batch->processed_files,
                'success_files' => $batch->success_files,
                'warning_files' => $batch->warning_files,
                'error_files' => $batch->error_files,
                'status' => $batch->status,
                'created_submission_ids' => collect($createdSubmissions)->pluck('id')->values()->toArray(),
                'error_count' => count($errors),
                'errors' => array_slice($errors, 0, 10),
            ]
        );

        ExamStatusUpdater::update($exam);

        return response()->json([
            'status' => count($createdSubmissions) > 0 ? 'success' : 'error',
            'message' => count($createdSubmissions) > 0
                ? 'Đã xử lý đợt chấm bài.'
                : 'Không có bài nào được chấm thành công.',
            'batch' => [
                'id' => $batch->id,
                'title' => $batch->title,
                'exam_group_id' => $batch->exam_group_id,
                'total_files' => $batch->total_files,
                'processed_files' => $batch->processed_files,
                'success_files' => $batch->success_files,
                'warning_files' => $batch->warning_files,
                'error_files' => $batch->error_files,
                'status' => $batch->status,
            ],
            'submissions' => $createdSubmissions,
            'errors' => $errors,
        ], count($createdSubmissions) > 0 ? 200 : 422);
    }

    public function show(Request $request, Submission $submission): View
    {
        $this->ensurePermission($request, 'result.view');

        $submission->load([
            'exam.examCodes',
            'examCode',
            'examGroup',
            'artifacts',
            'reviewer',
            'reviewLogs.reviewer',
        ]);

        if ((int) $submission->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền xem bài chấm này.');
        }

        $navQuery = Submission::query()
            ->whereHas('exam', function ($query) use ($request) {
                $query->where('teacher_id', $request->user()->id);
            });

        if ($request->filled('batch_id')) {
            $navQuery->where('submission_batch_id', $request->integer('batch_id'));
        } else {
            $navQuery->where('exam_id', $submission->exam_id);
        }

        if ($request->filled('exam_id')) {
            $navQuery->where('exam_id', $request->integer('exam_id'));
        }

        if ($request->filled('exam_code_id')) {
            $navQuery->where('exam_code_id', $request->integer('exam_code_id'));
        }

        if ($request->filled('exam_group_id')) {
            $navQuery->where('exam_group_id', $request->integer('exam_group_id'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'needs_review') {
                $navQuery->whereIn('status', ['warning', 'manual_review']);
            } else {
                $navQuery->where('status', $request->input('status'));
            }
        }

        if ($request->filled('student_code')) {
            $keyword = trim((string) $request->input('student_code'));
            $keywordMatchKey = StudentCodeHelper::matchKey($keyword);

            $navQuery->where(function ($query) use ($keyword, $keywordMatchKey) {
                $query->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%')
                    ->orWhere('original_filename', 'like', '%' . $keyword . '%')
                    ->orWhere('detected_exam_code', 'like', '%' . $keyword . '%');

                if ($keywordMatchKey !== '') {
                    $query->orWhere('student_code', 'like', '%' . $keywordMatchKey . '%')
                        ->orWhere('student_code_key', 'like', '%' . $keywordMatchKey . '%');
                }
            });
        }

        $totalInNav = (clone $navQuery)->count();

        $currentPosition = (clone $navQuery)
            ->where('id', '>', $submission->id)
            ->count() + 1;

        $previousSubmission = (clone $navQuery)
            ->where('id', '>', $submission->id)
            ->orderBy('id', 'asc')
            ->first();

        $nextSubmission = (clone $navQuery)
            ->where('id', '<', $submission->id)
            ->orderBy('id', 'desc')
            ->first();

        return view('teacher.grading.show', compact(
            'submission',
            'previousSubmission',
            'nextSubmission',
            'totalInNav',
            'currentPosition'
        ));
    }

    public function review(ReviewSubmissionRequest $request, Submission $submission): JsonResponse
    {
        $submission->load(['exam.examCodes', 'examCode']);

        if ((int) $submission->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền hiệu chỉnh bài chấm này.');
        }

        $questionCount = (int) $submission->total_questions;

        $studentCode = trim((string) $request->input('student_code', $submission->student_code));
        $studentCodeKey = StudentCodeHelper::matchKey($studentCode);

        $matchedStudent = null;

        if ($studentCodeKey !== '') {
            $matchedStudent = SchoolStudent::query()
                ->where('student_code_key', $studentCodeKey)
                ->first();
        }

        $studentNameFromSchool = trim((string) ($matchedStudent?->full_name ?? ''));
        $studentName = $studentNameFromSchool !== ''
            ? $studentNameFromSchool
            : ($submission->student_name ?: null);
        $detectedExamCode = trim((string) $request->input('detected_exam_code', $submission->detected_exam_code));
        $sheetNumber = trim((string) $request->input('sheet_number', $submission->sheet_number));
        $selectedExamCodeId = (int) $request->input('exam_code_id', $submission->exam_code_id);

        if ($studentCode === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Vui lòng nhập mã số sinh viên trước khi lưu hiệu chỉnh.',
            ], 422);
        }

        $selectedExamCode = $submission->exam
            ->examCodes()
            ->whereKey($selectedExamCodeId)
            ->first();

        if (!$selectedExamCode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Mã đề dùng để chấm không thuộc kỳ thi này.',
            ], 422);
        }

        $submittedAnswers = $request->validated('answers');
        $finalAnswers = [];

        for ($questionNumber = 1; $questionNumber <= $questionCount; $questionNumber++) {
            $key = (string) $questionNumber;
            $value = strtoupper(trim((string) ($submittedAnswers[$key] ?? $submittedAnswers[$questionNumber] ?? '')));

            if (!in_array($value, ['A', 'B', 'C', 'D'], true)) {
                $value = '';
            }

            $finalAnswers[$key] = $value;
        }

        $answerKeys = $selectedExamCode
            ->answerKeys()
            ->orderBy('question_number')
            ->pluck('correct_option', 'question_number')
            ->toArray();

        if (count($answerKeys) !== $questionCount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Mã đề này chưa đủ đáp án đúng nên không thể tính lại điểm.',
            ], 422);
        }

        $beforeAnswers = $submission->final_answers
            ?: $this->normalizeAnswerArray($submission->answers ?? [], $questionCount);

        $beforeMeta = [
            'student_code' => $submission->student_code,
            'detected_exam_code' => $submission->detected_exam_code,
            'sheet_number' => $submission->sheet_number,
            'exam_code_id' => $submission->exam_code_id,
            'exam_code' => optional($submission->examCode)->code,
            'score' => $submission->score,
            'correct_count' => $submission->correct_count,
            'wrong_count' => $submission->wrong_count,
            'blank_count' => $submission->blank_count,
            'multiple_count' => $submission->multiple_count,
            'status' => $submission->status,
        ];

        $afterMeta = [
            'student_code' => $studentCode,
            'detected_exam_code' => $detectedExamCode !== '' ? $detectedExamCode : null,
            'sheet_number' => $sheetNumber !== '' ? $sheetNumber : null,
            'exam_code_id' => $selectedExamCode->id,
            'exam_code' => $selectedExamCode->code,
        ];

        $gradeResult = $this->calculateScore(
            answerKeys: $answerKeys,
            studentAnswers: $finalAnswers,
            questionCount: $questionCount,
            scoreScale: (float) ($submission->exam?->score_scale ?: SystemSetting::getValue('omr_default_score_scale', 10))
        );

        $changedQuestions = $this->buildChangedQuestions(
            beforeAnswers: $beforeAnswers,
            afterAnswers: $finalAnswers,
            details: $gradeResult['details']
        );

        $metadataChanges = $this->buildMetadataChanges($beforeMeta, $afterMeta);

        if (count($changedQuestions) === 0 && count($metadataChanges) === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không có thay đổi nào để lưu.',
            ], 422);
        }

        DB::transaction(function () use (
            $request,
            $submission,
            $selectedExamCode,
            $studentCode,
            $studentCodeKey,
            $studentName,
            $detectedExamCode,
            $sheetNumber,
            $beforeAnswers,
            $finalAnswers,
            $changedQuestions,
            $metadataChanges,
            $beforeMeta,
            $afterMeta,
            $gradeResult,
        ) {
            $manualOverrides = $submission->manual_overrides ?? [];

            if (!is_array($manualOverrides)) {
                $manualOverrides = [];
            }

            foreach ($changedQuestions as $questionNumber => $change) {
                $manualOverrides[(string) $questionNumber] = [
                    'from' => $change['from'],
                    'to' => $change['to'],
                    'correct_option' => $change['correct_option'],
                    'status' => $change['status'],
                    'reason' => $request->input('note') ?: $request->input('review_note'),
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now()->toDateTimeString(),
                ];
            }

            if (count($metadataChanges) > 0) {
                $manualOverrides['_metadata'] = [
                    'changes' => $metadataChanges,
                    'reason' => $request->input('note') ?: $request->input('review_note'),
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now()->toDateTimeString(),
                ];
            }

            $submission->update([
                'exam_code_id' => $selectedExamCode->id,
                'student_code' => $studentCode,
                'student_code_key' => $studentCodeKey !== '' ? $studentCodeKey : null,
                'student_name' => $studentName,
                'detected_exam_code' => $detectedExamCode !== '' ? $detectedExamCode : null,
                'sheet_number' => $sheetNumber !== '' ? $sheetNumber : null,

                'final_answers' => $finalAnswers,
                'manual_overrides' => $manualOverrides,
                'correct_count' => $gradeResult['correct_count'],
                'wrong_count' => $gradeResult['wrong_count'],
                'blank_count' => $gradeResult['blank_count'],
                'multiple_count' => 0,
                'score' => $gradeResult['score'],
                'result_details' => $gradeResult['details'],
                'status' => 'reviewed',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            SubmissionReviewLog::create([
                'submission_id' => $submission->id,
                'reviewed_by' => $request->user()->id,
                'before_answers' => $beforeAnswers,
                'after_answers' => $finalAnswers,
                'changed_questions' => $changedQuestions,
                'before_meta' => $beforeMeta,
                'after_meta' => $afterMeta,
                'metadata_changes' => $metadataChanges,
                'note' => $request->input('note') ?: $request->input('review_note'),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]);
        });

        $submission->refresh();

        SystemLogWriter::write(
            'grading',
            'submission_review',
            "Hiệu chỉnh bài chấm {$submission->student_code}.",
            $submission,
            $beforeMeta,
            [
                'student_code' => $submission->student_code,
                'detected_exam_code' => $submission->detected_exam_code,
                'sheet_number' => $submission->sheet_number,
                'exam_code_id' => $submission->exam_code_id,
                'score' => $submission->score,
                'correct_count' => $submission->correct_count,
                'wrong_count' => $submission->wrong_count,
                'blank_count' => $submission->blank_count,
                'multiple_count' => $submission->multiple_count,
                'status' => $submission->status,
                'changed_questions_count' => count($changedQuestions),
                'metadata_changes_count' => count($metadataChanges),
                'changed_questions' => $changedQuestions,
                'metadata_changes' => $metadataChanges,
            ]
        );

        $submission->loadMissing('exam');

        if ($submission->exam) {
            ExamStatusUpdater::update($submission->exam);
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Đã lưu hiệu chỉnh, cập nhật thông tin bài làm và tính lại điểm.',
            'submission' => [
                'id' => $submission->id,
                'student_code' => $submission->student_code,
                'detected_exam_code' => $submission->detected_exam_code,
                'sheet_number' => $submission->sheet_number,
                'exam_code_id' => $submission->exam_code_id,
                'score' => $submission->score,
                'correct_count' => $submission->correct_count,
                'wrong_count' => $submission->wrong_count,
                'blank_count' => $submission->blank_count,
                'multiple_count' => $submission->multiple_count,
                'status' => $submission->status,
                'reviewed_by' => $submission->reviewed_by,
                'reviewed_at' => optional($submission->reviewed_at)->format('d/m/Y H:i'),
            ],
            'changed_questions' => $changedQuestions,
            'metadata_changes' => $metadataChanges,
        ]);
    }

    private function calculateScore(
        array $answerKeys,
        array $studentAnswers,
        int $questionCount,
        array $multipleQuestionNumbers = [],
        float $scoreScale = 10
    ): array {
        $correctCount = 0;
        $wrongCount = 0;
        $blankCount = 0;
        $details = [];

        for ($questionNumber = 1; $questionNumber <= $questionCount; $questionNumber++) {
            $key = (string) $questionNumber;

            $correctOption = strtoupper((string) ($answerKeys[$questionNumber] ?? $answerKeys[$key] ?? ''));
            $studentOption = strtoupper((string) ($studentAnswers[$key] ?? $studentAnswers[$questionNumber] ?? ''));

            $isMultipleQuestion = in_array($questionNumber, $multipleQuestionNumbers, true);

            if ($isMultipleQuestion) {
                $wrongCount++;
                $status = 'multiple';
            } elseif ($studentOption === '') {
                $blankCount++;
                $status = 'blank';
            } elseif ($studentOption === $correctOption) {
                $correctCount++;
                $status = 'correct';
            } else {
                $wrongCount++;
                $status = 'wrong';
            }

            $details[$key] = [
                'question_number' => $questionNumber,
                'correct_option' => $correctOption,
                'student_option' => $studentOption,
                'status' => $status,
            ];
        }

        $score = $questionCount > 0
            ? round(($correctCount / $questionCount) * $scoreScale, 2)
            : 0;

        return [
            'total_questions' => $questionCount,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'blank_count' => $blankCount,
            'score' => $score,
            'details' => $details,
        ];
    }

    private function storeOriginalImage($file, SubmissionBatch $batch, int $index): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            $extension = 'jpg';
        }

        $safeOriginalName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $safeOriginalName = $safeOriginalName !== '' ? $safeOriginalName : 'answer-sheet';

        $filename = now()->format('Ymd_His')
            . '_batch_' . $batch->id
            . '_file_' . ($index + 1)
            . '_' . $safeOriginalName
            . '.' . $extension;

        return $file->storeAs(
            'grading/batches/' . $batch->id . '/originals',
            $filename,
            'public'
        );
    }

    private function storeBase64Image(?string $base64Image, SubmissionBatch $batch, int $index, string $type): ?string
    {
        if (!$base64Image) {
            return null;
        }

        if (str_contains($base64Image, ',')) {
            $base64Image = explode(',', $base64Image, 2)[1];
        }

        $binary = base64_decode($base64Image, true);

        if ($binary === false) {
            return null;
        }

        $safeType = Str::slug($type);

        $filename = now()->format('Ymd_His')
            . '_batch_' . $batch->id
            . '_file_' . ($index + 1)
            . '_' . $safeType
            . '.jpg';

        $path = 'grading/batches/' . $batch->id . '/' . $safeType . '/' . $filename;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function getUploadedImages(GradeSubmissionRequest $request): array
    {
        if ($request->hasFile('images')) {
            return $request->file('images');
        }

        if ($request->hasFile('image')) {
            return [$request->file('image')];
        }

        return [];
    }

    private function normalizeAnswerArray(array|string|null $answers, int $questionCount): array
    {
        if (is_string($answers)) {
            $decoded = json_decode($answers, true);
            $answers = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($answers)) {
            $answers = [];
        }

        $normalized = [];

        for ($questionNumber = 1; $questionNumber <= $questionCount; $questionNumber++) {
            $key = (string) $questionNumber;
            $value = strtoupper(trim((string) ($answers[$key] ?? $answers[$questionNumber] ?? '')));

            if (!in_array($value, ['A', 'B', 'C', 'D'], true)) {
                $value = '';
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    private function buildChangedQuestions(array $beforeAnswers, array $afterAnswers, array $details): array
    {
        $changedQuestions = [];

        foreach ($afterAnswers as $questionNumber => $afterAnswer) {
            $key = (string) $questionNumber;
            $beforeAnswer = strtoupper(trim((string) ($beforeAnswers[$key] ?? '')));
            $afterAnswer = strtoupper(trim((string) $afterAnswer));

            if ($beforeAnswer === $afterAnswer) {
                continue;
            }

            $detail = $details[$key] ?? [];

            $changedQuestions[$key] = [
                'question_number' => (int) $questionNumber,
                'from' => $beforeAnswer,
                'to' => $afterAnswer,
                'correct_option' => $detail['correct_option'] ?? '',
                'status' => $detail['status'] ?? 'blank',
            ];
        }

        return $changedQuestions;
    }

    private function buildMetadataChanges(array $beforeMeta, array $afterMeta): array
    {
        $fields = [
            'student_code' => 'Mã số sinh viên',
            'detected_exam_code' => 'Mã đề AI đọc',
            'sheet_number' => 'Số thứ tự',
            'exam_code_id' => 'Mã đề dùng để chấm',
        ];

        $changes = [];

        foreach ($fields as $field => $label) {
            $beforeValue = (string) ($beforeMeta[$field] ?? '');
            $afterValue = (string) ($afterMeta[$field] ?? '');

            if ($beforeValue === $afterValue) {
                continue;
            }

            $changes[$field] = [
                'field' => $field,
                'label' => $label,
                'from' => $beforeMeta[$field] ?? null,
                'to' => $afterMeta[$field] ?? null,
            ];
        }

        return $changes;
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }

    private function ensureOwner(Request $request, ExamCode $examCode): void
    {
        if ((int) $examCode->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác với mã đề này.');
        }
    }
}

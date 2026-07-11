<?php

namespace App\Http\Controllers\Teacher;

use App\Support\StudentCodeHelper;
use App\Support\SystemLogWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\Teacher\ScoreSheetExport;
use App\Exports\Teacher\CompleteResultsExport;
use App\Exports\Teacher\ReconciliationSheetWord;
use App\Exports\Teacher\ResultsExport;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamCode;
use App\Models\ExamGroup;
use App\Models\SchoolStudent;
use App\Models\Submission;
use App\Models\SubmissionBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ResultController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensurePermission($request, 'result.view');

        $teacherId = $request->user()->id;

        $exams = Exam::query()
            ->where('teacher_id', $teacherId)
            ->with(['examCodes' => function ($query) {
                $query->orderBy('code');
            }, 'examGroups' => function ($query) {
                $query->with('examCode')->orderBy('group_name');
            }])
            ->latest()
            ->get();

        $batches = SubmissionBatch::query()
            ->where('teacher_id', $teacherId)
            ->with(['exam', 'examCode', 'examGroup'])
            ->latest()
            ->limit(30)
            ->get();

        $selectedBatch = null;

        if ($request->filled('batch_id')) {
            $selectedBatch = SubmissionBatch::query()
                ->where('teacher_id', $teacherId)
                ->with(['exam', 'examCode', 'examGroup'])
                ->find($request->integer('batch_id'));
        }

        $schoolStudentSummary = [
            'total_school_students' => SchoolStudent::query()->count(),
            'active_school_students' => SchoolStudent::query()
                ->where('student_status', 'Còn học')
                ->count(),
            'last_imported_at' => SchoolStudent::query()
                ->max('imported_at'),
        ];

        $resultsQuery = $this->baseResultsQuery($teacherId);
        $this->applyFilters($resultsQuery, $request);

        $results = $resultsQuery
            ->latest('graded_at')
            ->paginate(15)
            ->withQueryString();

        $summaryQuery = $this->baseResultsQuery($teacherId);
        $this->applyFilters($summaryQuery, $request, includeStatus: false);

        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'reviewed' => (clone $summaryQuery)->where('status', 'reviewed')->count(),
            'manual_review' => (clone $summaryQuery)->where('status', 'manual_review')->count(),
            'warning' => (clone $summaryQuery)->where('status', 'warning')->count(),
            'graded' => (clone $summaryQuery)->where('status', 'graded')->count(),
            'average_score' => round((float) (clone $summaryQuery)->avg('score'), 2),
            'max_score' => round((float) (clone $summaryQuery)->max('score'), 2),
            'min_score' => round((float) (clone $summaryQuery)->min('score'), 2),
        ];

        $completeResultData = $this->buildCompleteResults(
            teacherId: $teacherId,
            request: $request
        );

        $completeResults = $completeResultData['rows'];
        $completeSummary = $completeResultData['summary'];
        $selectedCompleteExamCode = $completeResultData['exam_code'];
        $selectedCompleteExamGroup = $completeResultData['exam_group'] ?? null;

        return view('teacher.results.index', compact(
            'exams',
            'batches',
            'results',
            'summary',
            'selectedBatch',
            'schoolStudentSummary',
            'completeResults',
            'completeSummary',
            'selectedCompleteExamCode',
            'selectedCompleteExamGroup'
        ));
    }

    public function export(Request $request)
    {
        $this->ensurePermission($request, 'result.export');

        $teacherId = $request->user()->id;

        if ($request->filled('exam_group_id') || $request->filled('exam_code_id')) {
            $completeData = $this->buildCompleteResults(
                teacherId: $teacherId,
                request: $request
            );

            $hasSubmissions = ($completeData['summary']['total_submissions'] ?? 0) > 0;

            if ($completeData['exam_code'] && $hasSubmissions) {
                $examCode = $completeData['exam_code'];
                $format = $request->input('format', 'score_sheet');

                // Phiếu ghi điểm (Excel/PDF) phải xuất theo Nhóm thi để có Ngày thi / Ca thi / Phòng thi.
                if (in_array($format, ['score_sheet', 'score_sheet_pdf'], true) && !$completeData['exam_group']) {
                    return back()->with('error', 'Vui lòng chọn Nhóm thi để xuất phiếu ghi điểm (có ngày thi, ca thi, phòng thi).');
                }

                if ($format === 'table') {
                    $filename = 'bang-diem-hoan-chinh-ma-de-' . $examCode->code . '-' . now()->format('Ymd-His') . '.xlsx';

                    SystemLogWriter::write(
                        'result',
                        'export_complete_table',
                        "Xuất bảng điểm hoàn chỉnh mã đề {$examCode->code}.",
                        $examCode,
                        [],
                        [
                            'format' => $format,
                            'filename' => $filename,
                            'exam_group_id' => $completeData['exam_group']?->id,
                            'total_submissions' => $completeData['summary']['total_submissions'] ?? 0,
                            'matched' => $completeData['summary']['matched'] ?? 0,
                            'extra' => $completeData['summary']['extra'] ?? 0,
                        ]
                    );

                    return Excel::download(
                        new CompleteResultsExport($completeData),
                        $filename
                    );
                }

                if ($format === 'score_sheet_pdf') {
                    $filename = 'phieu-ghi-diem-ma-de-' . $examCode->code . '-' . now()->format('Ymd-His') . '.pdf';

                    SystemLogWriter::write(
                        'result',
                        'export_score_sheet_pdf',
                        "Xuất phiếu ghi điểm PDF mã đề {$examCode->code}.",
                        $examCode,
                        [],
                        [
                            'format' => $format,
                            'filename' => $filename,
                            'exam_group_id' => $completeData['exam_group']?->id,
                            'total_submissions' => $completeData['summary']['total_submissions'] ?? 0,
                            'matched' => $completeData['summary']['matched'] ?? 0,
                            'extra' => $completeData['summary']['extra'] ?? 0,
                        ]
                    );

                    $pdf = Pdf::loadView('teacher.results.pdf.score-sheet', [
                        'rows' => $completeData['rows'],
                        'examCode' => $examCode,
                        'examGroup' => $completeData['exam_group'] ?? null,
                    ])->setPaper('a4', 'portrait');

                    return $pdf->download($filename);
                }

                $filename = 'phieu-ghi-diem-ma-de-' . $examCode->code . '-' . now()->format('Ymd-His') . '.xlsx';

                SystemLogWriter::write(
                    'result',
                    'export_score_sheet',
                    "Xuất phiếu ghi điểm Excel mã đề {$examCode->code}.",
                    $examCode,
                    [],
                    [
                        'format' => $format,
                        'filename' => $filename,
                        'exam_group_id' => $completeData['exam_group']?->id,
                        'total_submissions' => $completeData['summary']['total_submissions'] ?? 0,
                        'matched' => $completeData['summary']['matched'] ?? 0,
                        'extra' => $completeData['summary']['extra'] ?? 0,
                    ]
                );

                return Excel::download(
                    new ScoreSheetExport($completeData),
                    $filename
                );
            }
        }

        $resultsQuery = $this->baseResultsQuery($teacherId);
        $this->applyFilters($resultsQuery, $request);

        if (!(clone $resultsQuery)->exists()) {
            return back()->with('error', 'Không có dữ liệu phù hợp để xuất Excel.');
        }

        $filename = 'bang-diem-bai-cham-optimark-' . now()->format('Ymd-His') . '.xlsx';

        SystemLogWriter::write(
            'result',
            'export_results',
            'Xuất bảng điểm bài đã chấm.',
            null,
            [],
            [
                'filename' => $filename,
                'total_rows' => (clone $resultsQuery)->count(),
                'filters' => [
                    'exam_id' => $request->input('exam_id'),
                    'exam_code_id' => $request->input('exam_code_id'),
                    'exam_group_id' => $request->input('exam_group_id'),
                    'batch_id' => $request->input('batch_id'),
                    'status' => $request->input('status'),
                    'student_code' => $request->input('student_code'),
                ],
            ]
        );

        return Excel::download(
            new ResultsExport($resultsQuery),
            $filename
        );
    }

    /**
     * Xuất phiếu đối chiếu kết quả chấm từng câu (Word) cho toàn bộ bài của một nhóm thi.
     * Đáp án + Hệ thống đọc điền sẵn; cột cần giảng viên xác nhận để trống theo mẫu.
     */
    public function reconciliationSheet(Request $request, ExamGroup $group)
    {
        $this->ensurePermission($request, 'result.export');

        $group->load(['exam', 'examCode']);

        if (!$group->exam || (int) $group->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền xuất phiếu cho nhóm thi này.');
        }

        $exam = $group->exam;

        // Bản đồ đáp án đúng theo từng mã đề của kỳ thi (bài đã hiệu chỉnh có thể đổi mã đề chấm).
        $answerKeyMap = [];

        foreach ($exam->examCodes()->with('answerKeys')->get() as $examCode) {
            $map = [];

            foreach ($examCode->answerKeys as $answerKey) {
                $map[(int) $answerKey->question_number] = strtoupper((string) $answerKey->correct_option);
            }

            $answerKeyMap[$examCode->id] = $map;
        }

        // Bỏ ảnh lỗi (không có dữ liệu chấm để đối chiếu).
        $submissions = $group->submissions()
            ->where('status', '!=', 'error')
            ->with('examCode')
            ->orderBy('sheet_number')
            ->orderBy('student_code')
            ->get();

        if ($submissions->isEmpty()) {
            return back()->with('error', 'Nhóm thi này chưa có bài chấm để xuất phiếu đối chiếu.');
        }

        $filename = 'phieu-doi-chieu-' . Str::slug($group->group_name ?: 'nhom-thi')
            . '-' . now()->format('Ymd-His') . '.docx';

        SystemLogWriter::write(
            'result',
            'export_reconciliation_sheet',
            "Xuất phiếu đối chiếu nhóm thi {$group->group_name} ({$submissions->count()} bài).",
            $group,
            [],
            [
                'exam_id' => $exam->id,
                'exam_group_id' => $group->id,
                'submission_count' => $submissions->count(),
                'filename' => $filename,
            ]
        );

        return (new ReconciliationSheetWord($exam, $group, $submissions, $answerKeyMap))
            ->download($filename);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }

    private function baseResultsQuery(int $teacherId): Builder
    {
        return Submission::query()
            ->where('teacher_id', $teacherId)
            ->with(['exam', 'examCode', 'examGroup', 'batch']);
    }

    private function applyFilters(Builder $query, Request $request, bool $includeStatus = true): void
    {
        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }

        if ($request->filled('exam_code_id')) {
            $query->where('exam_code_id', $request->integer('exam_code_id'));
        }

        if ($request->filled('exam_group_id')) {
            $query->where('exam_group_id', $request->integer('exam_group_id'));
        }

        if ($request->filled('batch_id')) {
            $query->where('submission_batch_id', $request->integer('batch_id'));
        }

        if ($includeStatus && $request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('student_code')) {
            $keyword = trim((string) $request->input('student_code'));
            $keywordMatchKey = StudentCodeHelper::matchKey($keyword);

            $query->where(function ($subQuery) use ($keyword, $keywordMatchKey) {
                $subQuery->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('student_name', 'like', '%' . $keyword . '%')
                    ->orWhere('original_filename', 'like', '%' . $keyword . '%')
                    ->orWhere('detected_exam_code', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%');

                if ($keywordMatchKey !== '') {
                    $subQuery->orWhere('student_code', 'like', '%' . $keywordMatchKey . '%');
                }
            });
        }
    }

    private function buildCompleteResults(int $teacherId, Request $request): array
    {
        $emptyResult = [
            'rows' => collect(),
            'summary' => [
                'total_submissions' => 0,
                'matched' => 0,
                'duplicate' => 0,
                'mismatch' => 0,
                'extra' => 0,
                'warning' => 0,
                'reviewed' => 0,
                'matched_by_student_code' => 0,
            ],
            'exam_code' => null,
            'exam_group' => null,
        ];

        $examGroup = null;
        $examCode = null;

        if ($request->filled('exam_group_id')) {
            $examGroup = ExamGroup::query()
                ->with(['exam', 'examCode.exam', 'examCode.answerKeys'])
                ->find($request->integer('exam_group_id'));

            if (!$examGroup || (int) $examGroup->exam->teacher_id !== (int) $teacherId) {
                return $emptyResult;
            }

            if (!$examGroup->examCode) {
                return [
                    ...$emptyResult,
                    'exam_group' => $examGroup,
                ];
            }

            $examCode = $examGroup->examCode;
        } elseif ($request->filled('exam_code_id')) {
            $examCode = ExamCode::query()
                ->with('exam')
                ->find($request->integer('exam_code_id'));

            if (!$examCode || (int) $examCode->exam->teacher_id !== (int) $teacherId) {
                return $emptyResult;
            }
        } else {
            return $emptyResult;
        }

        $submissionsQuery = Submission::query()
            ->where('teacher_id', $teacherId)
            ->where('exam_id', $examCode->exam_id)
            ->where('exam_code_id', $examCode->id)
            ->with(['exam', 'examCode', 'examGroup', 'batch']);

        if ($examGroup) {
            $submissionsQuery->where('exam_group_id', $examGroup->id);
        }

        if ($request->filled('student_code')) {
            $keyword = trim((string) $request->input('student_code'));
            $keywordMatchKey = StudentCodeHelper::matchKey($keyword);

            $submissionsQuery->where(function ($query) use ($keyword, $keywordMatchKey) {
                $query->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('student_name', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%')
                    ->orWhere('original_filename', 'like', '%' . $keyword . '%')
                    ->orWhere('detected_exam_code', 'like', '%' . $keyword . '%');

                if ($keywordMatchKey !== '') {
                    $query->orWhere('student_code', 'like', '%' . $keywordMatchKey . '%');
                }
            });
        }

        $submissions = $submissionsQuery
            ->latest('graded_at')
            ->get();

        if ($submissions->isEmpty()) {
            return [
                'rows' => collect(),
                'summary' => $emptyResult['summary'],
                'exam_code' => $examCode,
                'exam_group' => $examGroup,
            ];
        }

        $submissionStudentKeys = $submissions
            ->map(fn($submission) => $this->makeStudentCodeMatchKey($submission->student_code))
            ->filter()
            ->unique()
            ->values();

        $schoolStudentsByKey = SchoolStudent::query()
            ->whereIn('student_code_key', $submissionStudentKeys)
            ->get()
            ->groupBy('student_code_key')
            ->map(fn($students) => $students->first());

        $submissionGroupsByStudentCode = $submissions
            ->groupBy(function ($submission) {
                $key = $this->makeStudentCodeMatchKey($submission->student_code);

                return $key !== '' ? $key : 'submission_' . $submission->id;
            });

        $summary = [
            'total_submissions' => $submissions->count(),
            'matched' => 0,
            'duplicate' => 0,
            'mismatch' => 0,
            'extra' => 0,
            'warning' => 0,
            'reviewed' => 0,
            'matched_by_student_code' => 0,
        ];

        $rows = $submissions
            ->map(function ($submission) use (
                $examCode,
                $schoolStudentsByKey,
                $submissionGroupsByStudentCode,
                &$summary
            ) {
                $studentKey = $this->makeStudentCodeMatchKey($submission->student_code);
                $schoolStudent = $studentKey !== ''
                    ? $schoolStudentsByKey->get($studentKey)
                    : null;

                $student = $this->makeResultStudentForSubmission($submission, $schoolStudent);

                $sameStudentSubmissions = $studentKey !== ''
                    ? $submissionGroupsByStudentCode->get($studentKey, collect())
                    : collect([$submission]);

                $status = 'matched';
                $statusLabel = 'Đã khớp';
                $matchedBy = 'student_code';
                $note = 'Đã ghép bài chấm với kho sinh viên theo 10 số cuối MSSV.';

                if (!$schoolStudent) {
                    $status = 'extra';
                    $statusLabel = 'Ngoài kho';
                    $matchedBy = null;
                    $note = 'Không tìm thấy sinh viên trong kho sinh viên. Cần kiểm tra MSSV hoặc import lại kho sinh viên.';
                    $summary['extra']++;
                } elseif ($sameStudentSubmissions->count() > 1) {
                    $status = 'duplicate';
                    $statusLabel = 'Trùng bài';
                    $note = 'MSSV này có nhiều bài chấm. Hệ thống vẫn hiển thị từng bài để giảng viên kiểm tra.';
                    $summary['duplicate']++;
                } elseif (
                    $submission->detected_exam_code
                    && (string) $submission->detected_exam_code !== (string) $examCode->code
                ) {
                    $status = 'mismatch';
                    $statusLabel = 'Sai mã đề';
                    $note = 'Mã đề AI đọc khác mã đề đang chọn.';
                    $summary['mismatch']++;
                } elseif (in_array($submission->status, ['warning', 'manual_review'], true)) {
                    $status = 'warning';
                    $statusLabel = 'Cần kiểm tra';
                    $note = 'Bài có cảnh báo, nên mở chi tiết để kiểm tra.';
                    $summary['warning']++;
                } elseif ($submission->status === 'reviewed') {
                    $status = 'reviewed';
                    $statusLabel = 'Đã hiệu chỉnh';
                    $note = 'Bài đã được giảng viên hiệu chỉnh thủ công.';
                    $summary['reviewed']++;
                } else {
                    $summary['matched']++;
                    $summary['matched_by_student_code']++;
                }

                return [
                    'student' => $student,
                    'submission' => $submission,
                    'submission_count' => $sameStudentSubmissions->count(),
                    'matched_by' => $matchedBy,
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'note' => $note,
                    'sort_sheet_number' => $submission->sheet_number,
                    'sort_student_code' => $student->student_code,
                ];
            })
            ->sortBy(function (array $row) {
                $sheetNumber = $row['sort_sheet_number'];

                if ($sheetNumber === null || $sheetNumber === '') {
                    $sheetNumber = 999999;
                }

                return sprintf(
                    '%06d-%s',
                    (int) $sheetNumber,
                    (string) ($row['sort_student_code'] ?? '')
                );
            })
            ->values();

        return [
            'rows' => $rows,
            'summary' => $summary,
            'exam_code' => $examCode,
            'exam_group' => $examGroup,
        ];
    }

    private function makeResultStudentForSubmission(Submission $submission, ?SchoolStudent $schoolStudent): object
    {
        $fullName = $schoolStudent?->full_name
            ?: trim((string) (($schoolStudent?->last_name ?? '') . ' ' . ($schoolStudent?->first_name ?? '')));

        if ($fullName === '') {
            $fullName = (string) ($submission->student_name ?: '');
        }

        $classGroup = $schoolStudent?->class_code
            ?: $schoolStudent?->class_name
            ?: '';

        return (object) [
            'id' => $schoolStudent?->id,

            // STT/Số tờ lấy từ bài thi AI đọc được.
            'sheet_number' => $submission->sheet_number,

            // MSSV ưu tiên lấy từ kho nếu ghép được.
            'student_code' => $schoolStudent?->student_code ?: $submission->student_code,

            'student_name' => $fullName,
            'full_name' => $fullName,
            'date_of_birth' => $schoolStudent?->date_of_birth,
            'class_group' => $classGroup,
            'class_code' => $schoolStudent?->class_code,
            'class_name' => $schoolStudent?->class_name,
            'student_status' => $schoolStudent?->student_status,

            // STT gốc trong file sinh viên, chỉ để tra cứu nếu cần.
            'school_sheet_number' => $schoolStudent?->sheet_number,
        ];
    }

    private function makeStudentCodeMatchKey(?string $studentCode): string
    {
        return StudentCodeHelper::matchKey($studentCode);
    }
}

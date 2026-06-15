<?php

namespace App\Http\Controllers\Teacher;

use App\Support\StudentCodeHelper;
use App\Support\SystemLogWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\Teacher\ScoreSheetExport;
use App\Exports\Teacher\CompleteResultsExport;
use App\Exports\Teacher\ResultsExport;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamCode;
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
        $teacherId = $request->user()->id;

        $exams = Exam::query()
            ->where('teacher_id', $teacherId)
            ->with(['examCodes' => function ($query) {
                $query->orderBy('code');
            }])
            ->latest()
            ->get();

        $batches = SubmissionBatch::query()
            ->where('teacher_id', $teacherId)
            ->with(['exam', 'examCode'])
            ->latest()
            ->limit(30)
            ->get();

        $selectedBatch = null;

        if ($request->filled('batch_id')) {
            $selectedBatch = SubmissionBatch::query()
                ->where('teacher_id', $teacherId)
                ->with(['exam', 'examCode'])
                ->find($request->integer('batch_id'));
        }

        $studentListStats = collect();

        $schoolStudentSummary = [
            'total_students' => SchoolStudent::query()->count(),
            'active_students' => SchoolStudent::query()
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
        $extraSubmissions = $completeResultData['extra_submissions'];
        $completeSummary = $completeResultData['summary'];
        $selectedCompleteExamCode = $completeResultData['exam_code'];

        return view('teacher.results.index', compact(
            'exams',
            'batches',
            'results',
            'summary',
            'selectedBatch',
            'studentListStats',
            'schoolStudentSummary',
            'completeResults',
            'extraSubmissions',
            'completeSummary',
            'selectedCompleteExamCode'
        ));
    }

    public function export(Request $request)
    {
        $teacherId = $request->user()->id;

        if ($request->filled('exam_code_id')) {
            $completeData = $this->buildCompleteResults(
                teacherId: $teacherId,
                request: $request
            );

            $hasImportedStudentList = ($completeData['summary']['total_students'] ?? 0) > 0;

            if ($completeData['exam_code'] && $hasImportedStudentList) {
                $examCode = $completeData['exam_code'];
                $format = $request->input('format', 'score_sheet');
                $includeExtra = $request->boolean('include_extra');

                if (!$includeExtra) {
                    $completeData['extra_submissions'] = collect();
                    $completeData['summary']['extra'] = 0;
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
                            'include_extra' => $includeExtra,
                            'total_students' => $completeData['summary']['total_students'] ?? 0,
                            'matched' => $completeData['summary']['matched'] ?? 0,
                            'missing' => $completeData['summary']['missing'] ?? 0,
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
                            'include_extra' => $includeExtra,
                            'total_students' => $completeData['summary']['total_students'] ?? 0,
                            'matched' => $completeData['summary']['matched'] ?? 0,
                            'missing' => $completeData['summary']['missing'] ?? 0,
                            'extra' => $completeData['summary']['extra'] ?? 0,
                        ]
                    );

                    $pdf = Pdf::loadView('teacher.results.pdf.score-sheet', [
                        'rows' => $completeData['rows'],
                        'extraSubmissions' => $completeData['extra_submissions'],
                        'examCode' => $examCode,
                        'includeExtra' => $includeExtra,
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
                        'include_extra' => $includeExtra,
                        'total_students' => $completeData['summary']['total_students'] ?? 0,
                        'matched' => $completeData['summary']['matched'] ?? 0,
                        'missing' => $completeData['summary']['missing'] ?? 0,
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

    private function baseResultsQuery(int $teacherId): Builder
    {
        return Submission::query()
            ->where('teacher_id', $teacherId)
            ->with(['exam', 'examCode', 'batch']);
    }

    private function applyFilters(Builder $query, Request $request, bool $includeStatus = true): void
    {
        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }

        if ($request->filled('exam_code_id')) {
            $query->where('exam_code_id', $request->integer('exam_code_id'));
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
        $examCodeId = $request->integer('exam_code_id');

        $emptyResult = [
            'rows' => collect(),
            'extra_submissions' => collect(),
            'summary' => [
                'total_students' => 0,
                'matched' => 0,
                'missing' => 0,
                'duplicate' => 0,
                'mismatch' => 0,
                'extra' => 0,
                'warning' => 0,
                'reviewed' => 0,
                'matched_by_student_code' => 0,
                'matched_by_sheet_number' => 0,
            ],
            'exam_code' => null,
        ];

        if (!$examCodeId) {
            return $emptyResult;
        }

        $examCode = ExamCode::query()
            ->with('exam')
            ->find($examCodeId);

        if (!$examCode || (int) $examCode->exam->teacher_id !== (int) $teacherId) {
            return $emptyResult;
        }

        $submissionsQuery = Submission::query()
            ->where('teacher_id', $teacherId)
            ->where('exam_id', $examCode->exam_id)
            ->where('exam_code_id', $examCode->id)
            ->with(['exam', 'examCode', 'batch']);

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
                'extra_submissions' => collect(),
                'summary' => $emptyResult['summary'],
                'exam_code' => $examCode,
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
            'total_students' => $submissions->count(),
            'matched' => 0,
            'missing' => 0,
            'duplicate' => 0,
            'mismatch' => 0,
            'extra' => 0,
            'warning' => 0,
            'reviewed' => 0,
            'matched_by_student_code' => 0,
            'matched_by_sheet_number' => 0,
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
            'extra_submissions' => collect(),
            'summary' => $summary,
            'exam_code' => $examCode,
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

    private function pickBestSubmission($submissions): ?Submission
    {
        $priority = [
            'reviewed' => 0,
            'graded' => 1,
            'warning' => 2,
            'manual_review' => 3,
        ];

        return $submissions
            ->sortBy(function ($submission) use ($priority) {
                $statusPriority = $priority[$submission->status] ?? 9;
                $timestamp = optional($submission->graded_at)->timestamp ?? 0;

                return sprintf('%02d-%010d', $statusPriority, 9999999999 - $timestamp);
            })
            ->first();
    }

    private function makeStudentCodeMatchKey(?string $studentCode): string
    {
        return StudentCodeHelper::matchKey($studentCode);
    }
}

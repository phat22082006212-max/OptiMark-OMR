<?php

namespace App\Http\Controllers\Teacher;

use App\Support\StudentCodeHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\Teacher\ScoreSheetExport;
use App\Exports\Teacher\CompleteResultsExport;
use App\Exports\Teacher\ResultsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ImportExamStudentsRequest;
use App\Imports\Teacher\ExamStudentsImport;
use App\Models\Exam;
use App\Models\ExamCode;
use App\Models\ExamStudent;
use App\Models\Submission;
use App\Models\SubmissionBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $studentListStats = ExamStudent::query()
            ->whereHas('exam', function ($query) use ($teacherId) {
                $query->where('teacher_id', $teacherId);
            })
            ->selectRaw('exam_code_id, COUNT(*) as total_students, MAX(imported_at) as last_imported_at')
            ->groupBy('exam_code_id')
            ->with(['examCode.exam'])
            ->get()
            ->keyBy('exam_code_id');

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

                    return Excel::download(
                        new CompleteResultsExport($completeData),
                        $filename
                    );
                }

                if ($format === 'score_sheet_pdf') {
                    $filename = 'phieu-ghi-diem-ma-de-' . $examCode->code . '-' . now()->format('Ymd-His') . '.pdf';

                    $pdf = Pdf::loadView('teacher.results.pdf.score-sheet', [
                        'rows' => $completeData['rows'],
                        'extraSubmissions' => $completeData['extra_submissions'],
                        'examCode' => $examCode,
                        'includeExtra' => $includeExtra,
                    ])->setPaper('a4', 'portrait');

                    return $pdf->download($filename);
                }

                $filename = 'phieu-ghi-diem-ma-de-' . $examCode->code . '-' . now()->format('Ymd-His') . '.xlsx';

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

        return Excel::download(
            new ResultsExport($resultsQuery),
            $filename
        );
    }

    public function importStudents(ImportExamStudentsRequest $request): RedirectResponse
    {
        $teacherId = $request->user()->id;

        $examCode = ExamCode::query()
            ->with('exam')
            ->findOrFail($request->validated('exam_code_id'));

        if ((int) $examCode->exam->teacher_id !== (int) $teacherId) {
            abort(403, 'Bạn không có quyền import danh sách cho mã đề này.');
        }

        $replaceOld = $request->boolean('replace_old');

        $import = new ExamStudentsImport(
            examCode: $examCode,
            importedBy: $teacherId
        );

        DB::transaction(function () use ($request, $examCode, $replaceOld, $import) {
            if ($replaceOld) {
                ExamStudent::query()
                    ->where('exam_code_id', $examCode->id)
                    ->delete();
            }

            Excel::import(
                $import,
                $request->file('student_file')
            );
        });

        if ($import->importedCount === 0 && $import->updatedCount === 0) {
            return back()
                ->with('error', 'Không import được sinh viên nào. Vui lòng kiểm tra lại file danh sách.')
                ->with('import_errors', $import->errors)
                ->with('import_warnings', $import->warnings);
        }

        $message = "Đã import danh sách mã đề {$examCode->code}: thêm {$import->importedCount}, cập nhật {$import->updatedCount}, bỏ qua {$import->skippedCount} dòng.";

        return back()
            ->with('success', $message)
            ->with('import_errors', $import->errors)
            ->with('import_warnings', $import->warnings);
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

        $studentsQuery = ExamStudent::query()
            ->where('exam_code_id', $examCode->id)
            ->where('exam_id', $examCode->exam_id);

        if ($request->filled('student_code')) {
            $keyword = trim((string) $request->input('student_code'));
            $keywordMatchKey = StudentCodeHelper::matchKey($keyword);

            $studentsQuery->where(function ($query) use ($keyword, $keywordMatchKey) {
                $query->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('student_name', 'like', '%' . $keyword . '%')
                    ->orWhere('class_group', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%');

                if ($keywordMatchKey !== '') {
                    $query->orWhere('student_code', 'like', '%' . $keywordMatchKey . '%');
                }
            });
        }

        $students = $studentsQuery
            ->orderByRaw('COALESCE(sort_order, 999999)')
            ->orderBy('student_code')
            ->get();

        $submissions = Submission::query()
            ->where('teacher_id', $teacherId)
            ->where('exam_id', $examCode->exam_id)
            ->where('exam_code_id', $examCode->id)
            ->with(['exam', 'examCode', 'batch'])
            ->latest('graded_at')
            ->get();

        $submissionsByStudentCode = $submissions
            ->filter(function ($submission) {
                return $this->makeStudentCodeMatchKey($submission->student_code) !== '';
            })
            ->groupBy(function ($submission) {
                return $this->makeStudentCodeMatchKey($submission->student_code);
            });

        $studentCodes = $students
            ->pluck('student_code')
            ->map(fn($code) => $this->makeStudentCodeMatchKey($code))
            ->filter()
            ->unique()
            ->values();

        $submissionsBySheetNumber = $submissions
            ->filter(function ($submission) {
                return trim((string) $submission->sheet_number) !== '';
            })
            ->groupBy(function ($submission) {
                return trim((string) $submission->sheet_number);
            });

        $studentSheetNumbers = $students
            ->pluck('sheet_number')
            ->map(fn($sheetNumber) => trim((string) $sheetNumber))
            ->filter()
            ->unique()
            ->values();

        $usedSubmissionIds = collect();

        $summary = [
            'total_students' => $students->count(),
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

        $rows = $students->map(function ($student) use (
            $submissionsByStudentCode,
            $submissionsBySheetNumber,
            $examCode,
            &$summary,
            &$usedSubmissionIds,
        ) {
            $studentCode = $this->makeStudentCodeMatchKey($student->student_code);
            $studentSheetNumber = trim((string) $student->sheet_number);

            $matchedBy = 'student_code';

            $matchedSubmissions = $studentCode !== ''
                ? $submissionsByStudentCode->get($studentCode, collect())
                : collect();
            if ($matchedSubmissions->isEmpty() && $studentSheetNumber !== '') {
                $matchedSubmissions = $submissionsBySheetNumber->get($studentSheetNumber, collect());
                $matchedBy = 'sheet_number';
            }

            if ($matchedSubmissions->isEmpty()) {
                $summary['missing']++;

                return [
                    'student' => $student,
                    'submission' => null,
                    'submission_count' => 0,
                    'matched_by' => null,
                    'status' => 'missing',
                    'status_label' => 'Chưa có bài',
                    'note' => 'Sinh viên có trong danh sách nhưng chưa có bài chấm.',
                ];
            }

            $bestSubmission = $this->pickBestSubmission($matchedSubmissions);

            $usedSubmissionIds->push($bestSubmission->id);
            if ($matchedBy === 'sheet_number') {
                $summary['matched_by_sheet_number']++;
            } else {
                $summary['matched_by_student_code']++;
            }

            $status = 'matched';
            $statusLabel = 'Đã khớp';
            $note = $matchedBy === 'sheet_number'
                ? 'Đã ghép dự phòng theo STT/Số tờ.'
                : 'Đã khớp bài chấm theo 10 số cuối MSSV.';

            if ($matchedSubmissions->count() > 1) {
                $status = 'duplicate';
                $statusLabel = 'Trùng bài';
                $note = $matchedBy === 'sheet_number'
                    ? 'STT/Số tờ này có nhiều bài chấm. Hệ thống đang lấy bài ưu tiên mới nhất/đã hiệu chỉnh.'
                    : 'MSSV này có nhiều bài chấm. Hệ thống đang lấy bài ưu tiên mới nhất/đã hiệu chỉnh.';
                $summary['duplicate']++;
            }

            if (
                $bestSubmission->detected_exam_code
                && (string) $bestSubmission->detected_exam_code !== (string) $examCode->code
            ) {
                $status = 'mismatch';
                $statusLabel = 'Sai mã đề';
                $note = $matchedBy === 'sheet_number'
                    ? 'Đã ghép theo STT/Số tờ, nhưng mã đề AI đọc khác mã đề trong danh sách.'
                    : 'Mã đề AI đọc khác mã đề trong danh sách.';
                $summary['mismatch']++;
            } elseif (in_array($bestSubmission->status, ['warning', 'manual_review'], true)) {
                $status = 'warning';
                $statusLabel = 'Cần kiểm tra';
                $note = 'Bài có cảnh báo, nên mở chi tiết để kiểm tra.';
                $summary['warning']++;
            } elseif ($bestSubmission->status === 'reviewed') {
                $status = 'reviewed';
                $statusLabel = 'Đã hiệu chỉnh';
                $note = 'Bài đã được giảng viên hiệu chỉnh thủ công.';
                $summary['reviewed']++;
            } elseif ($matchedSubmissions->count() === 1) {
                $summary['matched']++;
            }

            return [
                'student' => $student,
                'submission' => $bestSubmission,
                'submission_count' => $matchedSubmissions->count(),
                'matched_by' => $matchedBy,
                'status' => $status,
                'status_label' => $statusLabel,
                'note' => $note,
            ];
        });

        $extraSubmissions = $submissions
            ->reject(function ($submission) use ($studentCodes, $studentSheetNumbers, $usedSubmissionIds) {
                if ($usedSubmissionIds->contains($submission->id)) {
                    return true;
                }

                $studentCode = $this->makeStudentCodeMatchKey($submission->student_code);
                $sheetNumber = trim((string) $submission->sheet_number);

                if ($studentCode !== '' && $studentCodes->contains($studentCode)) {
                    return true;
                }

                if ($sheetNumber !== '' && $studentSheetNumbers->contains($sheetNumber)) {
                    return true;
                }

                return false;
            })
            ->values();

        $summary['extra'] = $extraSubmissions->count();

        return [
            'rows' => $rows,
            'extra_submissions' => $extraSubmissions,
            'summary' => $summary,
            'exam_code' => $examCode,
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

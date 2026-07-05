<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamRequest;
use App\Http\Requests\Teacher\UpdateExamRequest;
use App\Models\Exam;
use App\Support\SystemLogWriter;
use App\Support\ExamStatusUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Subject;
use App\Models\SystemSetting;

class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensurePermission($request, 'exam.view');

        $query = Exam::query()
            ->where('teacher_id', $request->user()->id)
            ->withCount(['examCodes', 'examGroups', 'answerKeys', 'submissions'])
            ->latest();

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);

            $query->where(function ($q) use ($keyword) {
                $q->where('subject_name', 'like', "%{$keyword}%")
                    ->orWhere('subject_code', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exams = $query->paginate(10)->withQueryString();

        return view('teacher.exams.index', compact('exams'));
    }

    public function create(Request $request): View
    {
        $this->ensurePermission($request, 'exam.create');

        $subjects = Subject::query()
            ->where('unit_code', 'KH03')
            ->orderBy('subject_code')
            ->get(['id', 'subject_code', 'subject_name', 'credit_count']);

        $defaultQuestionCount = min(100, max(1, (int) SystemSetting::getValue('omr_default_question_count', 40)));
        $defaultScoreScale = min(100, max(1, (float) SystemSetting::getValue('omr_default_score_scale', 10)));

        return view('teacher.exams.create', compact(
            'subjects',
            'defaultQuestionCount',
            'defaultScoreScale'
        ));
    }

    public function store(StoreExamRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['question_count'] = (int) (
            $validated['question_count']
            ?? SystemSetting::getValue('omr_default_question_count', 40)
        );

        $validated['score_scale'] = (float) (
            $validated['score_scale']
            ?? SystemSetting::getValue('omr_default_score_scale', 10)
        );

        $validated['teacher_id'] = $request->user()->id;
        $validated['status'] = 'draft';
        $validated['is_published'] = false;

        $exam = Exam::create($validated);

        SystemLogWriter::write(
            'exam',
            'exam_create',
            "Tạo kỳ thi {$exam->subject_code} - {$exam->subject_name}.",
            $exam,
            [],
            [
                'exam_id' => $exam->id,
                'subject_code' => $exam->subject_code,
                'subject_name' => $exam->subject_name,
                'question_count' => $exam->question_count,
                'status' => $exam->status,
            ]
        );

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã tạo kỳ thi thành công.');
    }

    public function show(Request $request, Exam $exam): View
    {
        $this->ensurePermission($request, 'exam.view');
        $this->ensureOwner($request, $exam);

        $exam->loadCount([
            'examCodes',
            'examGroups',
            'answerKeys',
            'submissions',
            'submissionBatches',
        ]);

        $exam->load([
            'teacher',
            'examCodes' => fn($query) => $query
                ->withCount([
                    'answerKeys',
                    'submissions',
                    'examGroups',
                ])
                ->latest(),
            'examGroups' => fn($query) => $query
                ->with(['examCode'])
                ->withCount('submissions')
                ->orderBy('group_name'),
        ]);

        return view('teacher.exams.show', compact('exam'));
    }

    public function edit(Request $request, Exam $exam): View
    {
        $this->ensurePermission($request, 'exam.update');
        $this->ensureOwner($request, $exam);

        $subjects = Subject::query()
            ->where('unit_code', 'KH03')
            ->orderBy('subject_code')
            ->get(['id', 'subject_code', 'subject_name', 'credit_count']);

        return view('teacher.exams.edit', compact('exam', 'subjects'));
    }

    public function update(UpdateExamRequest $request, Exam $exam): RedirectResponse
    {
        $this->ensureOwner($request, $exam);

        $oldValues = [
            'subject_code' => $exam->subject_code,
            'subject_name' => $exam->subject_name,
            'question_count' => $exam->question_count,
            'status' => $exam->status,
        ];

        $validated = $request->validated();

        $exam->update($validated);

        ExamStatusUpdater::update($exam);
        $exam->refresh();

        SystemLogWriter::write(
            'exam',
            'exam_update',
            "Cập nhật kỳ thi {$exam->subject_code} - {$exam->subject_name}.",
            $exam,
            $oldValues,
            [
                'subject_code' => $exam->subject_code,
                'subject_name' => $exam->subject_name,
                'question_count' => $exam->question_count,
                'status' => $exam->status,
            ]
        );

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã cập nhật kỳ thi thành công.');
    }

    public function destroy(Request $request, Exam $exam): RedirectResponse
    {
        $this->ensurePermission($request, 'exam.delete');
        $this->ensureOwner($request, $exam);

        if ($exam->status !== 'draft') {
            SystemLogWriter::write(
                'exam',
                'exam_delete_blocked',
                "Không thể xóa kỳ thi {$exam->subject_code} vì không ở trạng thái nháp.",
                $exam,
                [
                    'exam_id' => $exam->id,
                    'subject_code' => $exam->subject_code,
                    'subject_name' => $exam->subject_name,
                    'status' => $exam->status,
                ],
                [
                    'reason' => 'not_draft',
                ]
            );

            return back()->with('error', 'Chỉ được xóa kỳ thi đang ở trạng thái nháp.');
        }

        $oldValues = [
            'exam_id' => $exam->id,
            'subject_code' => $exam->subject_code,
            'subject_name' => $exam->subject_name,
            'question_count' => $exam->question_count,
            'status' => $exam->status,
        ];

        SystemLogWriter::write(
            'exam',
            'exam_delete',
            "Xóa kỳ thi {$exam->subject_code} - {$exam->subject_name}.",
            $exam,
            $oldValues,
            []
        );

        $exam->delete();

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Đã xóa kỳ thi thành công.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $this->ensurePermission($request, 'exam.delete');

        $ids = collect($request->input('ids', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return back()->with('warning', 'Chưa chọn kỳ thi nào để xóa.');
        }

        $exams = Exam::query()
            ->whereIn('id', $ids)
            ->where('teacher_id', $request->user()->id)
            ->get();

        $deleted = 0;
        $skipped = 0;

        foreach ($exams as $exam) {
            if ($exam->status !== 'draft') {
                $skipped++;
                continue;
            }

            $exam->delete();
            $deleted++;
        }

        SystemLogWriter::write(
            'exam',
            'exam_bulk_delete',
            "Xóa hàng loạt {$deleted} kỳ thi vào thùng rác (bỏ qua {$skipped} không phải nháp).",
            null,
            ['ids' => $ids->all(), 'deleted' => $deleted, 'skipped' => $skipped],
            []
        );

        $message = "Đã chuyển {$deleted} kỳ thi vào thùng rác.";

        if ($skipped > 0) {
            $message .= " Bỏ qua {$skipped} kỳ thi không ở trạng thái nháp (chỉ xóa được kỳ thi nháp).";
        }

        return back()->with($deleted > 0 ? 'success' : 'warning', $message);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }

    private function ensureOwner(Request $request, Exam $exam): void
    {
        if ((int) $exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền truy cập kỳ thi này.');
        }
    }
}

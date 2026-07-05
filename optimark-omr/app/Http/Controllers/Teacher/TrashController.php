<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(Request $request): View
    {
        $exams = Exam::onlyTrashed()
            ->where('teacher_id', $request->user()->id)
            ->withCount([
                'examCodes' => fn ($query) => $query->withTrashed(),
                'submissions' => fn ($query) => $query->withTrashed(),
                'examGroups' => fn ($query) => $query->withTrashed(),
            ])
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        return view('teacher.trash.index', compact('exams'));
    }

    public function restore(Request $request, int $exam): RedirectResponse
    {
        $this->ensurePermission($request);

        $model = $this->find($request, $exam);
        $model->restore();

        SystemLogWriter::write(
            'exam',
            'exam_restore',
            "Khôi phục kỳ thi {$model->subject_code} - {$model->subject_name} (kèm dữ liệu con).",
            $model,
            [],
            $model->toArray()
        );

        return back()->with('success', 'Đã khôi phục kỳ thi và toàn bộ dữ liệu liên quan.');
    }

    public function forceDelete(Request $request, int $exam): RedirectResponse
    {
        $this->ensurePermission($request);

        $model = $this->find($request, $exam);
        $old = $model->toArray();
        $label = "{$model->subject_code} - {$model->subject_name}";

        $model->forceDelete();

        SystemLogWriter::write(
            'exam',
            'exam_force_delete',
            "Xóa vĩnh viễn kỳ thi {$label} (kèm mã đề, đáp án, nhóm thi, bài chấm).",
            null,
            $old,
            []
        );

        return back()->with('success', 'Đã xóa vĩnh viễn kỳ thi và toàn bộ dữ liệu liên quan.');
    }

    private function ensurePermission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('exam.delete'), 403);
    }

    private function find(Request $request, int $exam): Exam
    {
        return Exam::onlyTrashed()
            ->where('teacher_id', $request->user()->id)
            ->findOrFail($exam);
    }
}

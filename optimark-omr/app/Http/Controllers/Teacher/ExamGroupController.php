<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamGroupRequest;
use App\Http\Requests\Teacher\UpdateExamGroupRequest;
use App\Models\Exam;
use App\Models\ExamGroup;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\ExamStatusUpdater;

class ExamGroupController extends Controller
{
    public function store(StoreExamGroupRequest $request, Exam $exam): RedirectResponse
    {
        $this->ensureOwner($request, $exam);

        $validated = $request->validated();
        $validated['exam_id'] = $exam->id;

        $examGroup = ExamGroup::create($validated);
        ExamStatusUpdater::update($exam);

        SystemLogWriter::write(
            'exam',
            'exam_group_create',
            "Thêm nhóm thi {$examGroup->group_name} cho kỳ thi {$exam->subject_code}.",
            $examGroup,
            [],
            $examGroup->toArray()
        );

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã thêm nhóm thi thành công.');
    }

    public function update(UpdateExamGroupRequest $request, Exam $exam, ExamGroup $examGroup): RedirectResponse
    {
        $this->ensureOwner($request, $exam);
        $this->ensureBelongsToExam($exam, $examGroup);

        $oldValues = $examGroup->toArray();
        $examGroup->update($request->validated());
        ExamStatusUpdater::update($exam);

        SystemLogWriter::write(
            'exam',
            'exam_group_update',
            "Cập nhật nhóm thi {$examGroup->group_name}.",
            $examGroup,
            $oldValues,
            $examGroup->fresh()->toArray()
        );

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã cập nhật nhóm thi thành công.');
    }

    public function destroy(Request $request, Exam $exam, ExamGroup $examGroup): RedirectResponse
    {
        $this->ensurePermission($request, 'exam.delete');
        $this->ensureOwner($request, $exam);
        $this->ensureBelongsToExam($exam, $examGroup);

        if ($examGroup->submissions()->exists()) {
            return back()->with('error', 'Không thể xóa nhóm thi đã có bài chấm.');
        }

        $oldValues = $examGroup->toArray();
        $label = $examGroup->group_name;

        $examGroup->forceDelete();
        ExamStatusUpdater::update($exam);

        SystemLogWriter::write(
            'exam',
            'exam_group_delete',
            "Xóa nhóm thi {$label}.",
            $exam,
            $oldValues,
            []
        );

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã xóa nhóm thi thành công.');
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }

    private function ensureOwner(Request $request, Exam $exam): void
    {
        if ((int) $exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác với kỳ thi này.');
        }
    }

    private function ensureBelongsToExam(Exam $exam, ExamGroup $examGroup): void
    {
        if ((int) $examGroup->exam_id !== (int) $exam->id) {
            abort(404);
        }
    }
}

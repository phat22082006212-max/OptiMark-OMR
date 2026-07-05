<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamCodeRequest;
use App\Models\Exam;
use App\Models\ExamCode;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\ExamStatusUpdater;

class ExamCodeController extends Controller
{
    public function store(StoreExamCodeRequest $request, Exam $exam): RedirectResponse
    {
        $this->ensureOwner($request, $exam);

        $examCode = $exam->examCodes()->create([
            'code' => strtoupper(trim($request->validated('code'))),
        ]);
        ExamStatusUpdater::update($exam);

        SystemLogWriter::write(
            'exam',
            'exam_code_create',
            "Thêm mã đề {$examCode->code} cho kỳ thi {$exam->subject_code}.",
            $examCode,
            [],
            [
                'exam_id' => $exam->id,
                'subject_code' => $exam->subject_code,
                'subject_name' => $exam->subject_name,
                'exam_code_id' => $examCode->id,
                'exam_code' => $examCode->code,
            ]
        );

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã thêm mã đề thành công.');
    }

    public function destroy(Request $request, Exam $exam, ExamCode $examCode): RedirectResponse
    {
        $this->ensurePermission($request, 'exam.delete');
        $this->ensureOwner($request, $exam);

        if ((int) $examCode->exam_id !== (int) $exam->id) {
            abort(404);
        }

        if ($examCode->answerKeys()->exists()) {
            SystemLogWriter::write(
                'exam',
                'exam_code_delete_blocked',
                "Không thể xóa mã đề {$examCode->code} vì đã có đáp án.",
                $examCode,
                [
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                ],
                [
                    'reason' => 'has_answer_keys',
                ]
            );

            return back()->with('error', 'Không thể xóa mã đề đã có đáp án.');
        }

        if ($examCode->examGroups()->exists()) {
            SystemLogWriter::write(
                'exam',
                'exam_code_delete_blocked',
                "Không thể xóa mã đề {$examCode->code} vì đang được gán cho nhóm thi.",
                $examCode,
                [
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                ],
                [
                    'reason' => 'assigned_to_exam_groups',
                ]
            );

            return back()->with('error', 'Không thể xóa mã đề đang được gán cho nhóm thi.');
        }

        if ($examCode->submissions()->exists()) {
            SystemLogWriter::write(
                'exam',
                'exam_code_delete_blocked',
                "Không thể xóa mã đề {$examCode->code} vì đã có bài chấm.",
                $examCode,
                [
                    'exam_id' => $exam->id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                ],
                [
                    'reason' => 'has_submissions',
                ]
            );

            return back()->with('error', 'Không thể xóa mã đề đã có bài chấm.');
        }

        $oldValues = [
            'exam_id' => $exam->id,
            'subject_code' => $exam->subject_code,
            'subject_name' => $exam->subject_name,
            'exam_code_id' => $examCode->id,
            'exam_code' => $examCode->code,
        ];

        SystemLogWriter::write(
            'exam',
            'exam_code_delete',
            "Xóa mã đề {$examCode->code} khỏi kỳ thi {$exam->subject_code}.",
            $examCode,
            $oldValues,
            []
        );

        $examCode->forceDelete();

        ExamStatusUpdater::update($exam);

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã xóa mã đề thành công.');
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
}

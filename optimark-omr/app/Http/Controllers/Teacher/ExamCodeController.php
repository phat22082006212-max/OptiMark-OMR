<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamCodeRequest;
use App\Models\Exam;
use App\Models\ExamCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamCodeController extends Controller
{
    public function store(StoreExamCodeRequest $request, Exam $exam): RedirectResponse
    {
        $this->ensureOwner($request, $exam);

        $exam->examCodes()->create([
            'code' => strtoupper(trim($request->validated('code'))),
        ]);

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã thêm mã đề thành công.');
    }

    public function destroy(Request $request, Exam $exam, ExamCode $examCode): RedirectResponse
    {
        $this->ensureOwner($request, $exam);

        if ((int) $examCode->exam_id !== (int) $exam->id) {
            abort(404);
        }

        if ($examCode->answerKeys()->exists()) {
            return back()->with('error', 'Không thể xóa mã đề đã có đáp án.');
        }

        $examCode->delete();

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã xóa mã đề thành công.');
    }

    private function ensureOwner(Request $request, Exam $exam): void
    {
        if ((int) $exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác với kỳ thi này.');
        }
    }
}

<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamRequest;
use App\Http\Requests\Teacher\UpdateExamRequest;
use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $query = Exam::query()
            ->where('teacher_id', $request->user()->id)
            ->withCount(['examCodes', 'answerKeys'])
            ->latest();

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);

            $query->where(function ($q) use ($keyword) {
                $q->where('subject_name', 'like', "%{$keyword}%")
                    ->orWhere('subject_code', 'like', "%{$keyword}%")
                    ->orWhere('class_group', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exams = $query->paginate(10)->withQueryString();

        return view('teacher.exams.index', compact('exams'));
    }

    public function create(): View
    {
        return view('teacher.exams.create');
    }

    public function store(StoreExamRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['teacher_id'] = $request->user()->id;
        $validated['status'] = 'draft';
        $validated['is_published'] = false;

        $exam = Exam::create($validated);

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã tạo kỳ thi thành công.');
    }

    public function show(Request $request, Exam $exam): View
    {
        $this->ensureOwner($request, $exam);

        $exam->loadCount([
            'examCodes',
            'answerKeys',
            'examStudents',
            'submissions',
            'submissionBatches',
        ]);

        $exam->load([
            'teacher',
            'examCodes' => fn($query) => $query
                ->withCount([
                    'answerKeys',
                    'examStudents',
                    'submissions',
                ])
                ->latest(),
        ]);

        return view('teacher.exams.show', compact('exam'));
    }

    public function edit(Request $request, Exam $exam): View
    {
        $this->ensureOwner($request, $exam);

        return view('teacher.exams.edit', compact('exam'));
    }

    public function update(UpdateExamRequest $request, Exam $exam): RedirectResponse
    {
        $validated = $request->validated();

        $exam->update($validated);

        return redirect()
            ->route('teacher.exams.show', $exam)
            ->with('success', 'Đã cập nhật kỳ thi thành công.');
    }

    public function destroy(Request $request, Exam $exam): RedirectResponse
    {
        $this->ensureOwner($request, $exam);

        if ($exam->status !== 'draft') {
            return back()->with('error', 'Chỉ được xóa kỳ thi đang ở trạng thái nháp.');
        }

        $exam->delete();

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Đã xóa kỳ thi thành công.');
    }

    private function ensureOwner(Request $request, Exam $exam): void
    {
        if ((int) $exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền truy cập kỳ thi này.');
        }
    }
}

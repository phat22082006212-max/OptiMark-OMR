<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Http\Requests\StoreExamRequest;
use Illuminate\Support\Facades\Auth;

class ExamController extends Controller
{
    public function index()
    {
        $exams = Exam::where('user_id', Auth::id())
            ->withCount('examCodes')
            ->latest()
            ->get();

        return view('pages.exams.index', compact('exams'));
    }

    public function create()
    {
        return view('pages.exams.create');
    }

    public function store(StoreExamRequest $request)
    {
        $validated = $request->validated();
        $validated['user_id'] = Auth::id();

        Exam::create($validated);

        // THÊM THÔNG BÁO TOAST Ở ĐÂY
        return redirect()->route('exams.index')->with('success', 'Đã tạo kỳ thi mới thành công!');
    }

    public function show(Exam $exam)
    {
        if ($exam->user_id !== Auth::id()) {
            abort(403);
        }

        $exam->load('examCodes');

        return view('pages.exams.show', compact('exam'));
    }

    public function destroy(Exam $exam)
    {
        if ($exam->user_id !== Auth::id()) {
            abort(403);
        }

        $exam->delete();

        return redirect()->route('exams.index')->with('success', 'Đã xóa kỳ thi thành công.');
    }
}

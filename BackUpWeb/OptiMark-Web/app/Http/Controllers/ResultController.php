<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResultController extends Controller
{
    public function index(Request $request)
    {
        $exams = Exam::where('user_id', Auth::id())->latest()->get();

        $query = Submission::where('status', 'completed')
            ->whereHas('exam', function ($q) {
                $q->where('user_id', Auth::id());
            })
            ->with(['student', 'exam', 'examCode']);

        if ($request->has('exam_id') && $request->exam_id != '') {
            $query->where('exam_id', $request->exam_id);
        }

        $results = $query->orderBy('score', 'desc')->get();

        $totalStudents = $results->count();
        $averageScore = $totalStudents > 0 ? $results->avg('score') : 0;
        $totalAPlus = $results->where('score', '>=', 9.0)->count();
        $totalFailed = $results->where('score', '<', 4.0)->count();

        $aiAccuracy = 99.8;

        return view('pages.results', compact(
            'results',
            'exams',
            'averageScore',
            'totalAPlus',
            'totalFailed',
            'totalStudents',
            'aiAccuracy'
        ));
    }

    public function update(Request $request, $id)
    {
        $submission = Submission::findOrFail($id);

        if ($submission->student) {
            $submission->student->update([
                'student_code' => $request->student_code,
                'last_name' => $request->last_name,
                'first_name' => $request->first_name,
                'class_name' => $request->class_name,
            ]);
        }

        if ($request->has('exam_code_id')) {
            $submission->update([
                'exam_code_id' => $request->exam_code_id
            ]);
        }

        return back()->with('success', 'Đã cập nhật thông tin bài thi thành công!');
    }
}

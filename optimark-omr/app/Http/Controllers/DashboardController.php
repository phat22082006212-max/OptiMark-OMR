<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use App\Models\SchoolStudent;
use App\Models\Submission;
use App\Support\StudentCodeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function redirectByRole(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->hasRole('teacher')) {
            return redirect()->route('teacher.dashboard');
        }

        if ($user?->hasRole('student')) {
            return redirect()->route('student.dashboard');
        }

        return redirect()->route('login');
    }

    public function admin(): View
    {
        return view('admin.dashboard');
    }

    public function student(Request $request): View
    {
        $user = $request->user();

        $schoolStudent = SchoolStudent::query()
            ->where('user_id', $user->id)
            ->first();

        $publishedSubmissions = collect();
        $publishedCount = 0;
        $averageScore = null;
        $bestSubmission = null;
        $latestSubmission = null;

        if ($schoolStudent) {
            $studentKey = StudentCodeHelper::matchKey($schoolStudent->student_code);

            if ($studentKey !== '') {
                $baseQuery = Submission::query()
                    ->with(['exam', 'examCode', 'examGroup'])
                    ->whereHas('examGroup', function ($query) {
                        $query->whereNotNull('results_published_at');
                    });

                if (Schema::hasColumn('submissions', 'student_code_key')) {
                    $query = (clone $baseQuery)
                        ->where('student_code_key', $studentKey);

                    $publishedCount = (clone $query)->count();

                    $averageScore = (clone $query)
                        ->whereNotNull('score')
                        ->avg('score');

                    $bestSubmission = (clone $query)
                        ->whereNotNull('score')
                        ->orderByDesc('score')
                        ->first();

                    $latestSubmission = (clone $query)
                        ->latest('graded_at')
                        ->first();

                    $publishedSubmissions = (clone $query)
                        ->latest('graded_at')
                        ->limit(5)
                        ->get();
                } else {
                    $allSubmissions = $baseQuery
                        ->whereNotNull('student_code')
                        ->latest('graded_at')
                        ->get()
                        ->filter(function (Submission $submission) use ($studentKey) {
                            return StudentCodeHelper::matchKey($submission->student_code) === $studentKey;
                        })
                        ->values();

                    $publishedCount = $allSubmissions->count();

                    $averageScore = $allSubmissions
                        ->whereNotNull('score')
                        ->avg('score');

                    $bestSubmission = $allSubmissions
                        ->whereNotNull('score')
                        ->sortByDesc('score')
                        ->first();

                    $latestSubmission = $allSubmissions->first();

                    $publishedSubmissions = $allSubmissions->take(5);
                }
            }
        }

        return view('student.dashboard', compact(
            'schoolStudent',
            'publishedSubmissions',
            'publishedCount',
            'averageScore',
            'bestSubmission',
            'latestSubmission'
        ));
    }
}

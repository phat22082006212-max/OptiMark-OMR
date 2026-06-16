<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SchoolStudent;
use App\Models\Submission;
use App\Support\StudentCodeHelper;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function index(Request $request): View
    {
        $schoolStudent = $this->schoolStudent($request);

        $submissions = collect();

        if ($schoolStudent) {
            $studentKey = StudentCodeHelper::matchKey($schoolStudent->student_code);

            if ($studentKey !== '') {
                $query = Submission::query()
                    ->with(['exam', 'examCode', 'examGroup'])
                    ->whereHas('examGroup', fn($query) => $query->whereNotNull('results_published_at'))
                    ->latest('graded_at');

                if (Schema::hasColumn('submissions', 'student_code_key')) {
                    $submissions = $query
                        ->where('student_code_key', $studentKey)
                        ->paginate(10)
                        ->withQueryString();
                } else {
                    $publishedSubmissions = $query
                        ->whereNotNull('student_code')
                        ->get()
                        ->filter(function (Submission $submission) use ($studentKey) {
                            return StudentCodeHelper::matchKey($submission->student_code) === $studentKey;
                        })
                        ->values();

                    $page = LengthAwarePaginator::resolveCurrentPage();
                    $perPage = 10;

                    $submissions = new LengthAwarePaginator(
                        $publishedSubmissions->forPage($page, $perPage)->values(),
                        $publishedSubmissions->count(),
                        $perPage,
                        $page,
                        [
                            'path' => $request->url(),
                            'query' => $request->query(),
                        ]
                    );
                }
            }
        }

        return view('student.results.index', compact('schoolStudent', 'submissions'));
    }

    public function show(Request $request, Submission $submission): View
    {
        $schoolStudent = $this->schoolStudent($request);

        if (
            !$schoolStudent ||
            StudentCodeHelper::matchKey($submission->student_code) === '' ||
            StudentCodeHelper::matchKey($submission->student_code) !== StudentCodeHelper::matchKey($schoolStudent->student_code)
        ) {
            abort(404);
        }

        $submission->loadMissing(['exam.examCodes', 'examCode', 'examGroup', 'artifacts']);

        if (!$submission->examGroup?->results_published_at) {
            abort(404);
        }

        return view('student.results.show', compact('schoolStudent', 'submission'));
    }

    private function schoolStudent(Request $request): ?SchoolStudent
    {
        return SchoolStudent::query()
            ->where('user_id', $request->user()->id)
            ->first();
    }
}

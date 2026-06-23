<?php

namespace App\Http\Controllers;

use App\Models\SchoolStudent;
use App\Models\Submission;
use App\Support\StudentCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $allPublishedSubmissions = collect();

        $summary = [
            'published_count' => 0,
            'average_score' => null,
            'max_score' => null,
            'min_score' => null,
            'warning_count' => 0,
            'multiple_count' => 0,
            'best_submission' => null,
            'lowest_submission' => null,
            'latest_submission' => null,
        ];

        if ($schoolStudent) {
            $studentKey = StudentCodeHelper::matchKey($schoolStudent->student_code);

            if ($studentKey !== '') {
                $baseQuery = Submission::query()
                    ->with(['exam', 'examCode', 'examGroup'])
                    ->whereHas('examGroup', function ($query) {
                        $query->whereNotNull('results_published_at');
                    });

                if (Schema::hasColumn('submissions', 'student_code_key')) {
                    $allPublishedSubmissions = (clone $baseQuery)
                        ->where(function ($query) use ($studentKey) {
                            $query->where('student_code_key', $studentKey)
                                ->orWhere(function ($query) {
                                    $query->whereNull('student_code_key')
                                        ->whereNotNull('student_code');
                                });
                        })
                        ->latest('graded_at')
                        ->get()
                        ->filter(fn(Submission $submission) => $this->submissionBelongsToStudent($submission, $studentKey))
                        ->values();
                } else {
                    $allPublishedSubmissions = (clone $baseQuery)
                        ->whereNotNull('student_code')
                        ->latest('graded_at')
                        ->get()
                        ->filter(function (Submission $submission) use ($studentKey) {
                            return StudentCodeHelper::matchKey($submission->student_code) === $studentKey;
                        })
                        ->values();
                }

                $summary = $this->buildStudentSummary($allPublishedSubmissions);

                $publishedSubmissions = $allPublishedSubmissions
                    ->sortByDesc('graded_at')
                    ->take(5)
                    ->values();
            }
        }

        $publishedCount = $summary['published_count'];
        $averageScore = $summary['average_score'];
        $bestSubmission = $summary['best_submission'];
        $latestSubmission = $summary['latest_submission'];
        $lowestSubmission = $summary['lowest_submission'];
        $warningCount = $summary['warning_count'];
        $multipleCount = $summary['multiple_count'];

        return view('student.dashboard', compact(
            'schoolStudent',
            'publishedSubmissions',
            'publishedCount',
            'averageScore',
            'bestSubmission',
            'latestSubmission',
            'lowestSubmission',
            'warningCount',
            'multipleCount',
            'summary'
        ));
    }

    private function submissionBelongsToStudent(Submission $submission, string $studentKey): bool
    {
        $submissionKey = trim((string) ($submission->student_code_key ?? ''));

        if ($submissionKey === '') {
            $submissionKey = StudentCodeHelper::matchKey($submission->student_code);
        }

        return $studentKey !== '' && $submissionKey !== '' && $submissionKey === $studentKey;
    }

    private function buildStudentSummary(Collection $submissions): array
    {
        $scoredSubmissions = $submissions
            ->filter(fn(Submission $submission) => $submission->score !== null)
            ->values();

        return [
            'published_count' => $submissions->count(),

            'average_score' => $scoredSubmissions->count() > 0
                ? round((float) $scoredSubmissions->avg('score'), 2)
                : null,

            'max_score' => $scoredSubmissions->count() > 0
                ? round((float) $scoredSubmissions->max('score'), 2)
                : null,

            'min_score' => $scoredSubmissions->count() > 0
                ? round((float) $scoredSubmissions->min('score'), 2)
                : null,

            'warning_count' => $submissions
                ->filter(fn(Submission $submission) => $this->hasWarning($submission))
                ->count(),

            'multiple_count' => $submissions
                ->filter(fn(Submission $submission) => (int) ($submission->multiple_count ?? 0) > 0)
                ->count(),

            'best_submission' => $scoredSubmissions
                ->sortByDesc('score')
                ->first(),

            'lowest_submission' => $scoredSubmissions
                ->sortBy('score')
                ->first(),

            'latest_submission' => $submissions
                ->sortByDesc('graded_at')
                ->first(),
        ];
    }

    private function hasWarning(Submission $submission): bool
    {
        $warnings = $submission->warnings ?? [];

        if (is_string($warnings)) {
            $decodedWarnings = json_decode($warnings, true);
            $warnings = is_array($decodedWarnings) ? $decodedWarnings : [];
        }

        return in_array($submission->status, ['warning', 'manual_review'], true)
            || (int) ($submission->multiple_count ?? 0) > 0
            || (is_array($warnings) && count($warnings) > 0);
    }
}

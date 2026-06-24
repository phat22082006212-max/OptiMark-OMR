<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SchoolStudent;
use App\Models\Submission;
use App\Support\StudentCodeHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensurePermission($request);

        $schoolStudent = $this->schoolStudent($request);

        $filters = [
            'keyword' => trim((string) $request->input('keyword', '')),
            'semester' => trim((string) $request->input('semester', '')),
            'school_year' => trim((string) $request->input('school_year', '')),
            'warning_status' => trim((string) $request->input('warning_status', '')),
        ];

        if (!in_array($filters['warning_status'], ['has_warnings', 'no_warnings'], true)) {
            $filters['warning_status'] = '';
        }

        $perPage = 10;

        $submissions = new LengthAwarePaginator(
            collect(),
            0,
            $perPage,
            LengthAwarePaginator::resolveCurrentPage(),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $summary = $this->emptySummary();

        $filterOptions = [
            'semesters' => collect(),
            'school_years' => collect(),
        ];

        if ($schoolStudent) {
            $studentKey = StudentCodeHelper::matchKey($schoolStudent->student_code);

            if ($studentKey !== '') {
                if (Schema::hasColumn('submissions', 'student_code_key')) {
                    $baseQuery = $this->publishedSubmissionQuery()
                        ->where('student_code_key', $studentKey);

                    $allPublished = (clone $baseQuery)->get();

                    $summary = $this->buildSummary($allPublished);
                    $filterOptions = $this->buildFilterOptions($allPublished);

                    $filteredQuery = $this->applyDatabaseFilters(
                        query: clone $baseQuery,
                        filters: $filters
                    );

                    $submissions = $filteredQuery
                        ->latest('graded_at')
                        ->paginate($perPage)
                        ->withQueryString();
                } else {
                    $publishedSubmissions = $this->publishedSubmissionQuery()
                        ->whereNotNull('student_code')
                        ->get()
                        ->filter(function (Submission $submission) use ($studentKey) {
                            return StudentCodeHelper::matchKey($submission->student_code) === $studentKey;
                        })
                        ->values();

                    $summary = $this->buildSummary($publishedSubmissions);
                    $filterOptions = $this->buildFilterOptions($publishedSubmissions);

                    $filteredCollection = $this->applyCollectionFilters(
                        submissions: $publishedSubmissions,
                        filters: $filters
                    );

                    $submissions = $this->paginateCollection(
                        items: $filteredCollection,
                        request: $request,
                        perPage: $perPage
                    );
                }
            }
        }

        return view('student.results.index', compact(
            'schoolStudent',
            'submissions',
            'summary',
            'filters',
            'filterOptions'
        ));
    }

    public function show(Request $request, Submission $submission): View
    {
        $this->ensurePermission($request);

        $schoolStudent = $this->schoolStudent($request);

        if (!$schoolStudent) {
            abort(404);
        }

        $submission->loadMissing(['examGroup']);

        if (!$submission->examGroup?->results_published_at) {
            abort(404);
        }

        $studentKey = StudentCodeHelper::matchKey($schoolStudent->student_code);
        $submissionKey = trim((string) ($submission->student_code_key ?? ''));

        if ($submissionKey === '') {
            $submissionKey = StudentCodeHelper::matchKey($submission->student_code);
        }

        if ($studentKey === '' || $submissionKey === '' || $submissionKey !== $studentKey) {
            abort(404);
        }

        $submission->loadMissing(['exam.examCodes', 'examCode', 'examGroup', 'artifacts']);

        return view('student.results.show', compact('schoolStudent', 'submission'));
    }

    private function ensurePermission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('student.score.view'), 403);
    }

    private function schoolStudent(Request $request): ?SchoolStudent
    {
        return SchoolStudent::query()
            ->where('user_id', $request->user()->id)
            ->first();
    }

    private function publishedSubmissionQuery(): Builder
    {
        return Submission::query()
            ->with(['exam', 'examCode', 'examGroup'])
            ->whereHas('examGroup', function (Builder $query) {
                $query->whereNotNull('results_published_at');
            });
    }

    private function applyDatabaseFilters(Builder $query, array $filters): Builder
    {
        if ($filters['keyword'] !== '') {
            $keyword = $filters['keyword'];

            $query->where(function (Builder $query) use ($keyword) {
                $query->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('student_name', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%')
                    ->orWhere('detected_exam_code', 'like', '%' . $keyword . '%')
                    ->orWhereHas('exam', function (Builder $examQuery) use ($keyword) {
                        $examQuery->where('subject_code', 'like', '%' . $keyword . '%')
                            ->orWhere('subject_name', 'like', '%' . $keyword . '%');
                    })
                    ->orWhereHas('examCode', function (Builder $examCodeQuery) use ($keyword) {
                        $examCodeQuery->where('code', 'like', '%' . $keyword . '%');
                    })
                    ->orWhereHas('examGroup', function (Builder $examGroupQuery) use ($keyword) {
                        $examGroupQuery->where('group_name', 'like', '%' . $keyword . '%');
                    });
            });
        }

        if ($filters['semester'] !== '') {
            $query->whereHas('exam', function (Builder $examQuery) use ($filters) {
                $examQuery->where('semester', $filters['semester']);
            });
        }

        if ($filters['school_year'] !== '') {
            $query->whereHas('exam', function (Builder $examQuery) use ($filters) {
                $examQuery->where('school_year', $filters['school_year']);
            });
        }

        if ($filters['warning_status'] === 'has_warnings') {
            $query->where(function (Builder $query) {
                $query->whereIn('status', ['warning', 'manual_review'])
                    ->orWhere('multiple_count', '>', 0)
                    ->orWhere(function (Builder $warningQuery) {
                        $warningQuery->whereNotNull('warnings')
                            ->whereJsonLength('warnings', '>', 0);
                    });
            });
        }

        if ($filters['warning_status'] === 'no_warnings') {
            $query->whereNotIn('status', ['warning', 'manual_review'])
                ->where(function (Builder $query) {
                    $query->whereNull('multiple_count')
                        ->orWhere('multiple_count', 0);
                })
                ->where(function (Builder $query) {
                    $query->whereNull('warnings')
                        ->orWhereJsonLength('warnings', 0);
                });
        }

        return $query;
    }

    private function applyCollectionFilters(Collection $submissions, array $filters): Collection
    {
        return $submissions
            ->filter(function (Submission $submission) use ($filters) {
                if ($filters['keyword'] !== '') {
                    $keyword = Str::lower($filters['keyword']);

                    $haystack = Str::lower(implode(' ', [
                        $submission->student_code,
                        $submission->student_name,
                        $submission->sheet_number,
                        $submission->detected_exam_code,
                        $submission->exam?->subject_code,
                        $submission->exam?->subject_name,
                        $submission->examCode?->code,
                        $submission->examGroup?->group_name,
                    ]));

                    if (!str_contains($haystack, $keyword)) {
                        return false;
                    }
                }

                if ($filters['semester'] !== '' && (string) $submission->exam?->semester !== $filters['semester']) {
                    return false;
                }

                if ($filters['school_year'] !== '' && (string) $submission->exam?->school_year !== $filters['school_year']) {
                    return false;
                }

                if ($filters['warning_status'] === 'has_warnings' && !$this->hasWarning($submission)) {
                    return false;
                }

                if ($filters['warning_status'] === 'no_warnings' && $this->hasWarning($submission)) {
                    return false;
                }

                return true;
            })
            ->sortByDesc('graded_at')
            ->values();
    }

    private function paginateCollection(Collection $items, Request $request, int $perPage): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    private function buildSummary(Collection $submissions): array
    {
        $scoredSubmissions = $submissions
            ->filter(fn(Submission $submission) => $submission->score !== null)
            ->values();

        return [
            'total' => $submissions->count(),
            'average_score' => $scoredSubmissions->count() > 0
                ? round((float) $scoredSubmissions->avg('score'), 2)
                : null,
            'max_score' => $scoredSubmissions->count() > 0
                ? round((float) $scoredSubmissions->max('score'), 2)
                : null,
            'warning_count' => $submissions
                ->filter(fn(Submission $submission) => $this->hasWarning($submission))
                ->count(),
            'latest_submission' => $submissions
                ->sortByDesc('graded_at')
                ->first(),
        ];
    }

    private function buildFilterOptions(Collection $submissions): array
    {
        return [
            'semesters' => $submissions
                ->map(fn(Submission $submission) => $submission->exam?->semester)
                ->filter()
                ->unique()
                ->sort()
                ->values(),
            'school_years' => $submissions
                ->map(fn(Submission $submission) => $submission->exam?->school_year)
                ->filter()
                ->unique()
                ->sortDesc()
                ->values(),
        ];
    }

    private function emptySummary(): array
    {
        return [
            'total' => 0,
            'average_score' => null,
            'max_score' => null,
            'warning_count' => 0,
            'latest_submission' => null,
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

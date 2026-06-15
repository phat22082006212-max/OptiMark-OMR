<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Submission;
use App\Models\SubmissionBatch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $teacherId = (int) $request->user()->id;

        $range = (string) $request->input('range', '7d');

        if (!in_array($range, ['7d', '30d', 'all'], true)) {
            $range = '7d';
        }

        $dateFrom = match ($range) {
            '30d' => now()->subDays(29)->startOfDay(),
            'all' => null,
            default => now()->subDays(6)->startOfDay(),
        };

        $dateTo = now()->endOfDay();

        $submissionScope = Submission::query()
            ->where('teacher_id', $teacherId)
            ->whereNotNull('graded_at');

        if ($dateFrom) {
            $submissionScope->whereBetween('graded_at', [$dateFrom, $dateTo]);
        }

        $totalExams = Exam::query()
            ->where('teacher_id', $teacherId)
            ->count();

        $totalSubmissions = (clone $submissionScope)->count();

        $gradedCount = (clone $submissionScope)
            ->where('status', 'graded')
            ->count();

        $warningCount = (clone $submissionScope)
            ->where('status', 'warning')
            ->count();

        $manualReviewCount = (clone $submissionScope)
            ->where('status', 'manual_review')
            ->count();

        $reviewedCount = (clone $submissionScope)
            ->where('status', 'reviewed')
            ->count();

        $needReviewCount = $warningCount + $manualReviewCount;

        $averageScore = round((float) (clone $submissionScope)
            ->whereNotNull('score')
            ->avg('score'), 2);

        $maxScore = round((float) (clone $submissionScope)
            ->whereNotNull('score')
            ->max('score'), 2);

        $minScore = round((float) (clone $submissionScope)
            ->whereNotNull('score')
            ->min('score'), 2);

        $warningRate = $totalSubmissions > 0
            ? round(($needReviewCount / $totalSubmissions) * 100, 1)
            : 0;

        $reviewedRate = $totalSubmissions > 0
            ? round(($reviewedCount / $totalSubmissions) * 100, 1)
            : 0;

        $latestExams = Exam::query()
            ->where('teacher_id', $teacherId)
            ->withCount(['examCodes', 'answerKeys'])
            ->latest()
            ->limit(6)
            ->get();

        $latestBatchesQuery = SubmissionBatch::query()
            ->where('teacher_id', $teacherId)
            ->with(['exam', 'examCode']);

        if ($dateFrom) {
            $latestBatchesQuery->whereBetween('created_at', [$dateFrom, $dateTo]);
        }

        $latestBatches = $latestBatchesQuery
            ->latest()
            ->limit(6)
            ->get();

        $latestSubmissions = (clone $submissionScope)
            ->with(['exam', 'examCode', 'batch'])
            ->latest('graded_at')
            ->limit(8)
            ->get();

        $needReviewSubmissions = (clone $submissionScope)
            ->whereIn('status', ['warning', 'manual_review'])
            ->with(['exam', 'examCode', 'batch'])
            ->latest('graded_at')
            ->limit(6)
            ->get();

        $chartDays = $range === '7d' ? 6 : 29;

        $dailyStats = collect(range($chartDays, 0))->map(function (int $daysAgo) use ($teacherId) {
            $date = now()->subDays($daysAgo);
            $start = $date->copy()->startOfDay();
            $end = $date->copy()->endOfDay();

            return [
                'date' => $date->format('d/m'),
                'label' => $date->format('d/m/Y'),

                'total' => Submission::query()
                    ->where('teacher_id', $teacherId)
                    ->whereBetween('graded_at', [$start, $end])
                    ->count(),

                'warning' => Submission::query()
                    ->where('teacher_id', $teacherId)
                    ->whereIn('status', ['warning', 'manual_review'])
                    ->whereBetween('graded_at', [$start, $end])
                    ->count(),

                'reviewed' => Submission::query()
                    ->where('teacher_id', $teacherId)
                    ->where('status', 'reviewed')
                    ->whereBetween('graded_at', [$start, $end])
                    ->count(),
            ];
        })->values();

        $todaySubmissions = Submission::query()
            ->where('teacher_id', $teacherId)
            ->whereBetween('graded_at', [now()->startOfDay(), now()->endOfDay()])
            ->count();

        $thisWeekSubmissions = Submission::query()
            ->where('teacher_id', $teacherId)
            ->whereBetween('graded_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();

        $statusSummary = [
            'graded' => $gradedCount,
            'warning' => $warningCount,
            'manual_review' => $manualReviewCount,
            'reviewed' => $reviewedCount,
        ];

        $scoreSummary = [
            'average' => $averageScore,
            'max' => $maxScore,
            'min' => $minScore,
            'warning_rate' => $warningRate,
            'reviewed_rate' => $reviewedRate,
        ];

        $scores = (clone $submissionScope)
            ->whereNotNull('score')
            ->pluck('score')
            ->map(fn($score) => (float) $score);

        $scoreBuckets = collect([
            [
                'label' => '0 - <5',
                'min' => 0,
                'max' => 5,
            ],
            [
                'label' => '5 - <6.5',
                'min' => 5,
                'max' => 6.5,
            ],
            [
                'label' => '6.5 - <8',
                'min' => 6.5,
                'max' => 8,
            ],
            [
                'label' => '8 - <9',
                'min' => 8,
                'max' => 9,
            ],
            [
                'label' => '9 - 10',
                'min' => 9,
                'max' => 10.01,
            ],
        ])->map(function (array $bucket) use ($scores) {
            return [
                'label' => $bucket['label'],
                'count' => $scores
                    ->filter(fn(float $score) => $score >= $bucket['min'] && $score < $bucket['max'])
                    ->count(),
            ];
        })->values();

        $activitySummary = [
            'today_submissions' => $todaySubmissions,
            'this_week_submissions' => $thisWeekSubmissions,
        ];

        $attentionExams = (clone $submissionScope)
            ->select('exam_id')
            ->selectRaw('COUNT(*) as total_submissions')
            ->selectRaw("SUM(CASE WHEN status IN ('warning', 'manual_review') THEN 1 ELSE 0 END) as need_review_count")
            ->selectRaw('AVG(score) as average_score')
            ->whereNotNull('exam_id')
            ->groupBy('exam_id')
            ->havingRaw("SUM(CASE WHEN status IN ('warning', 'manual_review') THEN 1 ELSE 0 END) > 0")
            ->with('exam')
            ->orderByDesc('need_review_count')
            ->limit(5)
            ->get();

        return view('teacher.dashboard', compact(
            'range',
            'totalExams',
            'totalSubmissions',
            'needReviewCount',
            'reviewedCount',
            'latestExams',
            'latestBatches',
            'latestSubmissions',
            'needReviewSubmissions',
            'dailyStats',
            'statusSummary',
            'scoreSummary',
            'attentionExams',
            'scoreBuckets',
            'activitySummary'
        ));
    }
}

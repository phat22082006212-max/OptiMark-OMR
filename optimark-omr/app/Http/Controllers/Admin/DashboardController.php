<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\SchoolStudent;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $range = (string) $request->input('range', '30d');

        if (!in_array($range, ['7d', '30d', 'all'], true)) {
            $range = '30d';
        }

        $dateFrom = match ($range) {
            '7d' => now()->subDays(6)->startOfDay(),
            'all' => null,
            default => now()->subDays(29)->startOfDay(),
        };

        $dateTo = now()->endOfDay();

        $submissionScope = DB::table('submissions');

        if ($dateFrom) {
            $submissionScope->whereBetween('graded_at', [$dateFrom, $dateTo]);
        }

        $totalUsers = DB::table('users')->count();

        $activeUsers = DB::table('users')
            ->where('status', 'active')
            ->count();

        $lockedUsers = DB::table('users')
            ->where('status', '!=', 'active')
            ->count();

        $adminCount = $this->countUsersByRole('admin');
        $teacherCount = $this->countUsersByRole('teacher');
        $studentCount = $this->countUsersByRole('student');

        $totalExams = DB::table('exams')->count();
        $totalExamCodes = DB::table('exam_codes')->count();
        $totalAnswerKeys = DB::table('answer_keys')->count();
        $totalSchoolStudents = SchoolStudent::query()->count();
        $totalBatches = DB::table('submission_batches')->count();

        $totalSubmissions = (clone $submissionScope)
            ->whereNotNull('graded_at')
            ->count();

        $statusSummary = [
            'graded' => (clone $submissionScope)->where('status', 'graded')->count(),
            'warning' => (clone $submissionScope)->where('status', 'warning')->count(),
            'manual_review' => (clone $submissionScope)->where('status', 'manual_review')->count(),
            'reviewed' => (clone $submissionScope)->where('status', 'reviewed')->count(),
        ];

        $needReviewCount = $statusSummary['warning'] + $statusSummary['manual_review'];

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

        $roleSummary = DB::table('roles')
            ->leftJoin('role_user', 'roles.id', '=', 'role_user.role_id')
            ->select(
                'roles.id',
                'roles.name',
                'roles.display_name',
                DB::raw('COUNT(role_user.user_id) as user_count')
            )
            ->groupBy('roles.id', 'roles.name', 'roles.display_name')
            ->orderBy('roles.id')
            ->get();

        $dailyStats = $this->makeDailyStats($range);

        $teacherPerformance = $this->makeTeacherPerformance();

        $recentExams = DB::table('exams')
            ->leftJoin('users as teachers', 'exams.teacher_id', '=', 'teachers.id')
            ->select(
                'exams.id',
                'exams.subject_code',
                'exams.subject_name',
                'exams.class_group',
                'exams.exam_date',
                'exams.status',
                'exams.created_at',
                'teachers.name as teacher_name'
            )
            ->latest('exams.created_at')
            ->limit(6)
            ->get();

        $recentBatches = DB::table('submission_batches')
            ->leftJoin('users as teachers', 'submission_batches.teacher_id', '=', 'teachers.id')
            ->leftJoin('exams', 'submission_batches.exam_id', '=', 'exams.id')
            ->leftJoin('exam_codes', 'submission_batches.exam_code_id', '=', 'exam_codes.id')
            ->select(
                'submission_batches.id',
                'submission_batches.title',
                'submission_batches.status',
                'submission_batches.total_files',
                'submission_batches.processed_files',
                'submission_batches.success_files',
                'submission_batches.warning_files',
                'submission_batches.error_files',
                'submission_batches.created_at',
                'teachers.name as teacher_name',
                'exams.subject_code',
                'exams.subject_name',
                'exam_codes.code as exam_code'
            )
            ->latest('submission_batches.created_at')
            ->limit(6)
            ->get();

        $recentReviews = DB::table('submission_review_logs')
            ->leftJoin('users as reviewers', 'submission_review_logs.reviewed_by', '=', 'reviewers.id')
            ->leftJoin('submissions', 'submission_review_logs.submission_id', '=', 'submissions.id')
            ->leftJoin('exams', 'submissions.exam_id', '=', 'exams.id')
            ->select(
                'submission_review_logs.id',
                'submission_review_logs.note',
                'submission_review_logs.created_at',
                'reviewers.name as reviewer_name',
                'submissions.id as submission_id',
                'submissions.student_code',
                'submissions.score',
                'exams.subject_code'
            )
            ->latest('submission_review_logs.created_at')
            ->limit(6)
            ->get();

        $systemHealth = [
            'unknown_submissions' => DB::table('submissions')
                ->where('student_code', 'like', 'UNKNOWN%')
                ->count(),

            'review_backlog' => DB::table('submissions')
                ->whereIn('status', ['warning', 'manual_review'])
                ->count(),

            'empty_answer_key_exam_codes' => DB::table('exam_codes')
                ->leftJoin('answer_keys', 'exam_codes.id', '=', 'answer_keys.exam_code_id')
                ->select('exam_codes.id')
                ->groupBy('exam_codes.id')
                ->havingRaw('COUNT(answer_keys.id) = 0')
                ->get()
                ->count(),

            // Không còn dùng import danh sách theo mã đề.
            'empty_roster_exam_codes' => 0,

            // Kho sinh viên toàn trường.
            'school_students' => $totalSchoolStudents,
            'school_students_last_imported_at' => SchoolStudent::query()
                ->max('imported_at'),

            'failed_jobs' => DB::table('failed_jobs')->count(),
        ];

        $summary = [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'locked_users' => $lockedUsers,
            'admin_count' => $adminCount,
            'teacher_count' => $teacherCount,
            'student_count' => $studentCount,
            'total_exams' => $totalExams,
            'total_exam_codes' => $totalExamCodes,
            'total_answer_keys' => $totalAnswerKeys,
            'total_school_students' => $totalSchoolStudents,
            'total_imported_students' => $totalSchoolStudents,
            'total_batches' => $totalBatches,
            'total_submissions' => $totalSubmissions,
            'need_review_count' => $needReviewCount,
            'average_score' => $averageScore,
            'max_score' => $maxScore,
            'min_score' => $minScore,
            'warning_rate' => $warningRate,
        ];

        return view('admin.dashboard', compact(
            'range',
            'summary',
            'statusSummary',
            'roleSummary',
            'dailyStats',
            'teacherPerformance',
            'recentExams',
            'recentBatches',
            'recentReviews',
            'systemHealth'
        ));
    }

    private function countUsersByRole(string $roleName): int
    {
        return DB::table('users')
            ->join('role_user', 'users.id', '=', 'role_user.user_id')
            ->join('roles', 'role_user.role_id', '=', 'roles.id')
            ->where('roles.name', $roleName)
            ->distinct('users.id')
            ->count('users.id');
    }

    private function makeDailyStats(string $range): Collection
    {
        $days = $range === '7d' ? 6 : 29;

        $from = now()->subDays($days)->startOfDay();
        $to = now()->endOfDay();

        $rows = DB::table('submissions')
            ->selectRaw('DATE(graded_at) as day')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status IN ('warning', 'manual_review') THEN 1 ELSE 0 END) as need_review")
            ->selectRaw("SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed")
            ->whereNotNull('graded_at')
            ->whereBetween('graded_at', [$from, $to])
            ->groupByRaw('DATE(graded_at)')
            ->get()
            ->keyBy('day');

        return collect(range($days, 0))->map(function (int $daysAgo) use ($rows) {
            $date = now()->subDays($daysAgo);
            $key = $date->format('Y-m-d');
            $row = $rows->get($key);

            return [
                'date' => $date->format('d/m'),
                'label' => $date->format('d/m/Y'),
                'total' => (int) ($row->total ?? 0),
                'need_review' => (int) ($row->need_review ?? 0),
                'reviewed' => (int) ($row->reviewed ?? 0),
            ];
        })->values();
    }

    private function makeTeacherPerformance(): Collection
    {
        $teachers = DB::table('users')
            ->join('role_user', 'users.id', '=', 'role_user.user_id')
            ->join('roles', 'role_user.role_id', '=', 'roles.id')
            ->where('roles.name', 'teacher')
            ->select('users.id', 'users.name', 'users.email', 'users.status', 'users.last_login_at')
            ->orderBy('users.name')
            ->get();

        return $teachers->map(function ($teacher) {
            $submissionQuery = DB::table('submissions')
                ->where('teacher_id', $teacher->id);

            $totalSubmissions = (clone $submissionQuery)->count();

            $needReview = (clone $submissionQuery)
                ->whereIn('status', ['warning', 'manual_review'])
                ->count();

            return [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
                'status' => $teacher->status,
                'last_login_at' => $teacher->last_login_at,
                'exam_count' => DB::table('exams')
                    ->where('teacher_id', $teacher->id)
                    ->count(),
                'submission_count' => $totalSubmissions,
                'need_review_count' => $needReview,
                'average_score' => round((float) (clone $submissionQuery)
                    ->whereNotNull('score')
                    ->avg('score'), 2),
                'warning_rate' => $totalSubmissions > 0
                    ? round(($needReview / $totalSubmissions) * 100, 1)
                    : 0,
            ];
        })
            ->sortByDesc('submission_count')
            ->take(8)
            ->values();
    }
}

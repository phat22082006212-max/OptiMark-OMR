<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('admin.dashboard'), 403);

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

        $submissionScope = DB::table('submissions')
            ->whereNotNull('graded_at');

        if ($dateFrom) {
            $submissionScope->whereBetween('graded_at', [$dateFrom, $dateTo]);
        }

        $statusSummary = [
            'graded' => (clone $submissionScope)->where('status', 'graded')->count(),
            'warning' => (clone $submissionScope)->where('status', 'warning')->count(),
            'manual_review' => (clone $submissionScope)->where('status', 'manual_review')->count(),
            'reviewed' => (clone $submissionScope)->where('status', 'reviewed')->count(),
        ];

        $needReviewCount = $statusSummary['warning'] + $statusSummary['manual_review'];

        $totalSubmissions = (clone $submissionScope)->count();

        $summary = [
            'total_users' => DB::table('users')->count(),
            'active_users' => DB::table('users')->where('status', 'active')->count(),
            'locked_users' => DB::table('users')->where('status', '!=', 'active')->count(),
            'admin_count' => $this->countUsersByRole('admin'),
            'teacher_count' => $this->countUsersByRole('teacher'),
            'student_count' => $this->countUsersByRole('student'),

            'total_school_students' => SchoolStudent::query()->count(),
            'linked_student_accounts' => SchoolStudent::query()->whereNotNull('user_id')->count(),

            'total_subjects' => DB::table('subjects')->count(),
            'total_exam_codes' => DB::table('exam_codes')->count(),
            'total_answer_keys' => DB::table('answer_keys')->count(),

            'total_exams' => DB::table('exams')->count(),
            'total_exam_groups' => DB::table('exam_groups')->count(),
            'published_groups' => DB::table('exam_groups')->whereNotNull('results_published_at')->count(),

            'total_submissions' => $totalSubmissions,
            'need_review_count' => $needReviewCount,
            'warning_rate' => $totalSubmissions > 0
                ? round(($needReviewCount / $totalSubmissions) * 100, 1)
                : 0,
        ];

        $activityStats = $this->makeActivityStats($range);

        $recentLogs = DB::table('system_logs')
            ->select(
                'id',
                'username',
                'role_name',
                'action_group',
                'action_name',
                'description',
                'created_at'
            )
            ->latest('created_at')
            ->limit(8)
            ->get();

        $recentItems = $this->makeRecentItems();

        return view('admin.dashboard', compact(
            'range',
            'summary',
            'statusSummary',
            'activityStats',
            'recentLogs',
            'recentItems'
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

    private function makeActivityStats(string $range): Collection
    {
        $query = DB::table('submissions')
            ->selectRaw('DATE(graded_at) as day')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status IN ('warning', 'manual_review') THEN 1 ELSE 0 END) as need_review")
            ->selectRaw("SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed")
            ->whereNotNull('graded_at');

        if ($range !== 'all') {
            $days = $range === '7d' ? 6 : 29;
            $from = now()->subDays($days)->startOfDay();
            $to = now()->endOfDay();

            $rows = (clone $query)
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

        return $query
            ->groupByRaw('DATE(graded_at)')
            ->orderByRaw('DATE(graded_at)')
            ->get()
            ->map(function ($row) {
                $date = \Carbon\Carbon::parse($row->day);

                return [
                    'date' => $date->format('d/m'),
                    'label' => $date->format('d/m/Y'),
                    'total' => (int) $row->total,
                    'need_review' => (int) $row->need_review,
                    'reviewed' => (int) $row->reviewed,
                ];
            })
            ->values();
    }

    private function makeRecentItems(): Collection
    {
        $users = DB::table('users')
            ->select('id', 'name', 'email', 'username', 'status', 'created_at')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn($user) => [
                'type' => 'Tài khoản',
                'icon' => 'person_add',
                'title' => $user->name,
                'meta' => $user->email ?: $user->username,
                'badge' => $user->status === 'active' ? 'Hoạt động' : 'Khóa',
                'created_at' => $user->created_at,
            ]);

        $students = DB::table('school_students')
            ->select('id', 'student_code', 'full_name', 'class_code', 'created_at')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn($student) => [
                'type' => 'Sinh viên',
                'icon' => 'badge',
                'title' => $student->full_name,
                'meta' => trim(($student->student_code ?: '--') . ' · ' . ($student->class_code ?: '--')),
                'badge' => 'Kho SV',
                'created_at' => $student->created_at,
            ]);

        $exams = DB::table('exams')
            ->leftJoin('users as teachers', 'exams.teacher_id', '=', 'teachers.id')
            ->select(
                'exams.id',
                'exams.subject_code',
                'exams.subject_name',
                'exams.status',
                'exams.created_at',
                'teachers.name as teacher_name'
            )
            ->latest('exams.created_at')
            ->limit(5)
            ->get()
            ->map(fn($exam) => [
                'type' => 'Kỳ thi',
                'icon' => 'description',
                'title' => trim(($exam->subject_code ?: '--') . ' - ' . ($exam->subject_name ?: '--')),
                'meta' => $exam->teacher_name ?: 'Chưa có giảng viên',
                'badge' => $exam->status,
                'created_at' => $exam->created_at,
            ]);

        return collect()
            ->merge($users)
            ->merge($students)
            ->merge($exams)
            ->sortByDesc(fn($item) => $item['created_at'] ?? '')
            ->take(8)
            ->values();
    }
}

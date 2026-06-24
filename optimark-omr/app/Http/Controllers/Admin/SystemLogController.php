<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('system.log.view'), 403);

        $logsQuery = SystemLog::query()
            ->with('user')
            ->latest('created_at');

        if ($request->filled('action_group')) {
            $logsQuery->where('action_group', $request->input('action_group'));
        }

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));

            $logsQuery->where(function ($query) use ($keyword) {
                $query->where('username', 'like', '%' . $keyword . '%')
                    ->orWhere('role_name', 'like', '%' . $keyword . '%')
                    ->orWhere('action_name', 'like', '%' . $keyword . '%')
                    ->orWhere('description', 'like', '%' . $keyword . '%')
                    ->orWhere('ip_address', 'like', '%' . $keyword . '%');
            });
        }

        if ($request->filled('date_from')) {
            $logsQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $logsQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $logs = $logsQuery
            ->paginate(20)
            ->withQueryString();

        $actionGroups = SystemLog::query()
            ->select('action_group')
            ->distinct()
            ->orderBy('action_group')
            ->pluck('action_group');

        $summary = [
            'total_logs' => SystemLog::query()->count(),
            'today_logs' => SystemLog::query()->whereDate('created_at', today())->count(),
            'user_logs' => SystemLog::query()->where('action_group', 'user')->count(),
            'security_logs' => SystemLog::query()->whereIn('action_group', ['auth', 'security'])->count(),
        ];

        return view('admin.logs.index', compact(
            'logs',
            'actionGroups',
            'summary'
        ));
    }
}

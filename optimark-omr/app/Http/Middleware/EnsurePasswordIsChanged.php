<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$this->forcePasswordChangeEnabled()) {
            return $next($request);
        }

        if (!$user || !$user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('password.force-change.*', 'password.update', 'teacher.profile.password.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Bạn cần đổi mật khẩu tạm thời trước khi tiếp tục.',
                'redirect' => route($this->passwordChangeRouteFor($user)),
            ], 423);
        }

        return redirect()->route($this->passwordChangeRouteFor($user))
            ->with('warning', 'Vui lòng đổi mật khẩu tạm thời trước khi tiếp tục.');
    }

    private function passwordChangeRouteFor($user): string
    {
        if ($user?->isTeacher()) {
            return 'teacher.profile.password.edit';
        }

        return 'password.force-change.edit';
    }

    private function forcePasswordChangeEnabled(): bool
    {
        try {
            if (Schema::hasTable('system_settings')) {
                return SystemSetting::boolValue('security_force_change_password', true);
            }
        } catch (Throwable) {
        }

        return true;
    }
}

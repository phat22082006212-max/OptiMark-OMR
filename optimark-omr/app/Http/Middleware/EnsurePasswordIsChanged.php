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

        if ($request->routeIs('password.force-change.*', 'password.update', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Bạn cần đổi mật khẩu tạm thời trước khi tiếp tục.',
                'redirect' => route('password.force-change.edit'),
            ], 423);
        }

        return redirect()->route('password.force-change.edit')
            ->with('warning', 'Vui lòng đổi mật khẩu tạm thời trước khi tiếp tục.');
    }

    private function forcePasswordChangeEnabled(): bool
    {
        try {
            if (Schema::hasTable('system_settings')) {
                return SystemSetting::boolValue('security_force_change_password', true);
            }
        } catch (Throwable) {
            // Default to the existing strict behavior if settings are unavailable.
        }

        return true;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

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
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        SystemLogWriter::write(
            'auth',
            'login_success',
            "Đăng nhập thành công tài khoản {$user->email}.",
            $user,
            [],
            [
                'email' => $user->email,
                'last_login_at' => $user->last_login_at?->format('Y-m-d H:i:s'),
            ]
        );

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            SystemLogWriter::write(
                'auth',
                'logout',
                "Đăng xuất tài khoản {$user->email}.",
                $user,
                [],
                [
                    'email' => $user->email,
                ]
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}

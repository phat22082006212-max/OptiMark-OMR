<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForceChangePasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.force-change-password', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Đã đổi mật khẩu thành công.');
        }

        if ($user->hasRole('teacher')) {
            return redirect()->route('teacher.dashboard')
                ->with('success', 'Đã đổi mật khẩu thành công.');
        }

        if ($user->hasRole('student')) {
            return redirect()->route('student.dashboard')
                ->with('success', 'Đã đổi mật khẩu thành công.');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Đã đổi mật khẩu thành công.');
    }
}

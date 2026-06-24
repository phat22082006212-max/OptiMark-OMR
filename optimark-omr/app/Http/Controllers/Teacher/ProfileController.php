<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\UpdateTeacherPasswordRequest;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function editPassword(Request $request): View
    {
        return view('teacher.profile.password', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(UpdateTeacherPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $wasForced = Schema::hasColumn('users', 'must_change_password')
            && (bool) $user->must_change_password;

        $updateData = [
            'password' => Hash::make($validated['password']),
        ];

        if (Schema::hasColumn('users', 'must_change_password')) {
            $updateData['must_change_password'] = false;
        }

        if (Schema::hasColumn('users', 'force_password_change')) {
            $updateData['force_password_change'] = false;
        }

        if (Schema::hasColumn('users', 'password_changed_at')) {
            $updateData['password_changed_at'] = now();
        }

        $user->forceFill($updateData)->save();

        SystemLogWriter::write(
            'security',
            'teacher_password_update',
            'Giảng viên đổi mật khẩu.',
            $user,
            [],
            [
                'user_id' => $user->id,
                'email' => $user->email,
                'must_change_password_cleared' => $wasForced,
                'changed_at' => now()->format('Y-m-d H:i:s'),
            ]
        );

        return redirect()
            ->route('teacher.profile.password.edit')
            ->with('success', 'Đã đổi mật khẩu thành công.');
    }
}

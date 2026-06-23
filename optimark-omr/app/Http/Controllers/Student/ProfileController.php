<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SchoolStudent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $schoolStudent = SchoolStudent::query()
            ->where('user_id', $user->id)
            ->first();

        return view('student.profile.show', compact('user', 'schoolStudent'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Mật khẩu hiện tại không đúng.',
            ]);
        }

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

        $user->update($updateData);

        return back()->with('success', 'Đã đổi mật khẩu thành công.');
    }
}

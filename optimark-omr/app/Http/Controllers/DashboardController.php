<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function redirectByRole(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isTeacher()) {
            return redirect()->route('teacher.dashboard');
        }

        if ($user->isStudent()) {
            return redirect()->route('student.dashboard');
        }

        abort(403, 'Tài khoản chưa được phân quyền.');
    }

    public function admin()
    {
        return view('dashboards.admin');
    }

    public function teacher()
    {
        return view('dashboards.teacher');
    }

    public function student()
    {
        return view('dashboards.student');
    }
}

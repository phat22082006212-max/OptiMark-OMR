<?php

use App\Http\Controllers\DashboardController as MainDashboardController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\SystemLogController as AdminSystemLogController;
use App\Http\Controllers\Admin\SchoolStudentController as AdminSchoolStudentController;

use App\Http\Controllers\Teacher\AnswerKeyController as TeacherAnswerKeyController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ExamCodeController as TeacherExamCodeController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Teacher\ImportController as TeacherImportController;
use App\Http\Controllers\Teacher\ResultController as TeacherResultController;
use App\Http\Controllers\Teacher\SubmissionController as TeacherSubmissionController;

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [MainDashboardController::class, 'redirectByRole'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Admin routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('users', [AdminUserController::class, 'index'])
            ->name('users.index');

        Route::post('users', [AdminUserController::class, 'store'])
            ->name('users.store');

        Route::put('users/{user}', [AdminUserController::class, 'update'])
            ->name('users.update');

        Route::patch('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])
            ->name('users.toggle-status');

        Route::patch('users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])
            ->name('users.reset-password');
        Route::get('logs', [AdminSystemLogController::class, 'index'])
            ->name('logs.index');

        Route::get('students', [AdminSchoolStudentController::class, 'index'])
            ->name('students.index');

        Route::post('students', [AdminSchoolStudentController::class, 'store'])
            ->name('students.store');

        Route::delete('students/clear', [AdminSchoolStudentController::class, 'clear'])
            ->name('students.clear');

        Route::delete('students/{schoolStudent}', [AdminSchoolStudentController::class, 'destroy'])
            ->name('students.destroy');
    });

/*
|--------------------------------------------------------------------------
| Teacher routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::get('dashboard', [TeacherDashboardController::class, 'index'])
            ->name('dashboard');

        Route::resource('exams', TeacherExamController::class);

        Route::post('exams/{exam}/exam-codes', [TeacherExamCodeController::class, 'store'])
            ->name('exams.exam-codes.store');

        Route::delete('exams/{exam}/exam-codes/{examCode}', [TeacherExamCodeController::class, 'destroy'])
            ->name('exams.exam-codes.destroy');

        Route::get('exam-codes/{examCode}/answer-keys/edit', [TeacherAnswerKeyController::class, 'edit'])
            ->name('exam-codes.answer-keys.edit');

        Route::put('exam-codes/{examCode}/answer-keys', [TeacherAnswerKeyController::class, 'update'])
            ->name('exam-codes.answer-keys.update');

        Route::post('exam-codes/{examCode}/answer-keys/scan-ai', [TeacherAnswerKeyController::class, 'scanAi'])
            ->name('exam-codes.answer-keys.scan-ai');

        Route::get('import', [TeacherImportController::class, 'index'])
            ->name('import.index');

        Route::post('import', [TeacherImportController::class, 'store'])
            ->name('import.store');

        Route::get('import/template', [TeacherImportController::class, 'template'])
            ->name('import.template');

        Route::get('import/export', [TeacherImportController::class, 'export'])
            ->name('import.export');

        Route::delete('import/clear', [TeacherImportController::class, 'clear'])
            ->name('import.clear');

        Route::delete('import/{examStudent}', [TeacherImportController::class, 'destroy'])
            ->name('import.destroy');

        Route::get('grading', [TeacherSubmissionController::class, 'index'])
            ->name('grading.index');

        Route::post('grading', [TeacherSubmissionController::class, 'store'])
            ->name('grading.store');

        Route::put('grading/{submission}/review', [TeacherSubmissionController::class, 'review'])
            ->name('grading.review');

        Route::get('grading/{submission}', [TeacherSubmissionController::class, 'show'])
            ->name('grading.show');

        Route::get('results', [TeacherResultController::class, 'index'])
            ->name('results.index');

        Route::get('results/export', [TeacherResultController::class, 'export'])
            ->name('results.export');
    });

/*
|--------------------------------------------------------------------------
| Student routes
|--------------------------------------------------------------------------
| Tạm giữ route này cho mở rộng sau, chưa làm chức năng chính.
*/

Route::middleware(['auth', 'verified', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('dashboard', [MainDashboardController::class, 'student'])
            ->name('dashboard');
    });

/*
|--------------------------------------------------------------------------
| Profile routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

require __DIR__ . '/auth.php';

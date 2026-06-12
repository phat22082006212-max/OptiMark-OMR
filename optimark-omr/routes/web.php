<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Teacher\ExamCodeController as TeacherExamCodeController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Teacher\AnswerKeyController as TeacherAnswerKeyController;
use App\Http\Controllers\Teacher\SubmissionController as TeacherSubmissionController;
use App\Http\Controllers\Teacher\ResultController as TeacherResultController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'redirectByRole'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/teacher/dashboard', [DashboardController::class, 'teacher'])
        ->middleware('role:teacher')
        ->name('teacher.dashboard');

    Route::get('/student/dashboard', [DashboardController::class, 'student'])
        ->middleware('role:student')
        ->name('student.dashboard');
});

Route::middleware(['auth', 'verified', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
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

        Route::get('grading', [TeacherSubmissionController::class, 'index'])
            ->name('grading.index');

        Route::post('grading', [TeacherSubmissionController::class, 'store'])
            ->name('grading.store');

        Route::get('grading/{submission}', [TeacherSubmissionController::class, 'show'])
            ->name('grading.show');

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

        Route::post('results/import-students', [TeacherResultController::class, 'importStudents'])
            ->name('results.import-students');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

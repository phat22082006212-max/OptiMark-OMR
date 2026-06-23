<?php

use App\Http\Controllers\DashboardController as MainDashboardController;
use App\Http\Controllers\Auth\ForceChangePasswordController;
use App\Http\Controllers\ProfileController;



use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\SystemLogController as AdminSystemLogController;
use App\Http\Controllers\Admin\SchoolStudentController as AdminSchoolStudentController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\PermissionController as AdminPermissionController;

use App\Http\Controllers\Teacher\AnswerKeyController as TeacherAnswerKeyController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ExamCodeController as TeacherExamCodeController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Teacher\ExamGroupResultController as TeacherExamGroupResultController;
use App\Http\Controllers\Teacher\ExamGroupController as TeacherExamGroupController;
use App\Http\Controllers\Teacher\ResultController as TeacherResultController;
use App\Http\Controllers\Teacher\SubmissionController as TeacherSubmissionController;
use App\Http\Controllers\Teacher\AssistantController;

use App\Http\Controllers\Student\ResultController as StudentResultController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [MainDashboardController::class, 'redirectByRole'])
    ->middleware(['auth', 'verified', 'force.password'])
    ->name('dashboard');

Route::middleware(['auth', 'force.password'])->group(function () {
    Route::get('/password/force-change', [ForceChangePasswordController::class, 'edit'])
        ->name('password.force-change.edit');

    Route::put('/password/force-change', [ForceChangePasswordController::class, 'update'])
        ->name('password.force-change.update');
});

/*
|--------------------------------------------------------------------------
| Admin routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'force.password', 'role:admin'])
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

        Route::post('students/accounts/bulk', [AdminSchoolStudentController::class, 'bulkCreateAccounts'])
            ->name('students.accounts.bulk');

        Route::delete('students/clear', [AdminSchoolStudentController::class, 'clear'])
            ->name('students.clear');

        Route::post('students/{schoolStudent}/account', [AdminSchoolStudentController::class, 'createAccount'])
            ->name('students.account');

        Route::delete('students/{schoolStudent}', [AdminSchoolStudentController::class, 'destroy'])
            ->name('students.destroy');

        Route::get('subjects', [AdminSubjectController::class, 'index'])
            ->name('subjects.index');

        Route::post('subjects', [AdminSubjectController::class, 'store'])
            ->name('subjects.store');

        Route::delete('subjects/clear', [AdminSubjectController::class, 'clear'])
            ->name('subjects.clear');

        Route::delete('subjects/{subject}', [AdminSubjectController::class, 'destroy'])
            ->name('subjects.destroy');

        Route::get('settings', [SystemSettingController::class, 'index'])
            ->name('settings.index');

        Route::put('settings', [SystemSettingController::class, 'update'])
            ->name('settings.update');

        Route::patch('settings/reset-prompts', [SystemSettingController::class, 'resetPrompts'])
            ->name('settings.reset-prompts');

        Route::get('permissions', [AdminPermissionController::class, 'index'])
            ->name('permissions.index');

        Route::put('permissions', [AdminPermissionController::class, 'update'])
            ->name('permissions.update');
    });

/*
|--------------------------------------------------------------------------
| Teacher routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'force.password', 'role:teacher'])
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

        Route::post('exams/{exam}/groups', [TeacherExamGroupController::class, 'store'])
            ->name('exams.groups.store');

        Route::match(['put', 'patch'], 'exams/{exam}/groups/{examGroup}', [TeacherExamGroupController::class, 'update'])
            ->name('exams.groups.update');

        Route::delete('exams/{exam}/groups/{examGroup}', [TeacherExamGroupController::class, 'destroy'])
            ->name('exams.groups.destroy');

        Route::post('exam-groups/{examGroup}/publish-results', [TeacherExamGroupResultController::class, 'publish'])
            ->name('exam-groups.publish-results');

        Route::post('exam-groups/{examGroup}/unpublish-results', [TeacherExamGroupResultController::class, 'unpublish'])
            ->name('exam-groups.unpublish-results');

        Route::post('exam-groups/{examGroup}/send-result-notifications', [TeacherExamGroupResultController::class, 'sendNotifications'])
            ->name('exam-groups.send-result-notifications');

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

        Route::put('grading/{submission}/review', [TeacherSubmissionController::class, 'review'])
            ->name('grading.review');

        Route::get('grading/{submission}', [TeacherSubmissionController::class, 'show'])
            ->name('grading.show');

        Route::get('results', [TeacherResultController::class, 'index'])
            ->name('results.index');

        Route::get('results/export', [TeacherResultController::class, 'export'])
            ->name('results.export');

        Route::get('/assistant', [AssistantController::class, 'index'])
            ->name('assistant.index');

        Route::get('assistant/progress/{requestId}', [AssistantController::class, 'progress'])
            ->name('assistant.progress');
        Route::patch('assistant/{conversation}/rename', [AssistantController::class, 'rename'])
            ->name('assistant.rename');

        Route::get('/assistant/{conversation}', [AssistantController::class, 'index'])
            ->name('assistant.show');

        Route::post('/assistant/conversations', [AssistantController::class, 'createConversation'])
            ->name('assistant.conversations.create');

        Route::delete('/assistant/{conversation}', [AssistantController::class, 'destroy'])
            ->name('assistant.destroy');

        Route::patch('/assistant/{conversation}/pin', [AssistantController::class, 'togglePin'])
            ->name('assistant.pin');

        Route::post('/assistant/chat', [AssistantController::class, 'chat'])
            ->name('assistant.chat');
    });

/*
|--------------------------------------------------------------------------
| Student routes
|--------------------------------------------------------------------------
| Tạm giữ route này cho mở rộng sau, chưa làm chức năng chính.
*/

Route::middleware(['auth', 'verified', 'force.password', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('dashboard', [MainDashboardController::class, 'student'])
            ->name('dashboard');

        Route::get('results', [StudentResultController::class, 'index'])
            ->name('results.index');

        Route::get('results/{submission}', [StudentResultController::class, 'show'])
            ->name('results.show');

        Route::get('/profile', [StudentProfileController::class, 'show'])
            ->name('profile');

        Route::put('/profile/password', [StudentProfileController::class, 'updatePassword'])
            ->name('profile.password');
    });

/*
|--------------------------------------------------------------------------
| Profile routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'force.password'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

require __DIR__ . '/auth.php';

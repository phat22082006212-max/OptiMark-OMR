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
use App\Http\Controllers\Admin\TrashController as AdminTrashController;

use App\Http\Controllers\Teacher\AnswerKeyController as TeacherAnswerKeyController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ExamCodeController as TeacherExamCodeController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Teacher\ExamGroupResultController as TeacherExamGroupResultController;
use App\Http\Controllers\Teacher\ExamGroupController as TeacherExamGroupController;
use App\Http\Controllers\Teacher\ResultController as TeacherResultController;
use App\Http\Controllers\Teacher\SubmissionController as TeacherSubmissionController;
use App\Http\Controllers\Teacher\ProfileController as TeacherProfileController;
use App\Http\Controllers\Teacher\AssistantController;
use App\Http\Controllers\Teacher\TrashController as TeacherTrashController;

use App\Http\Controllers\Student\ResultController as StudentResultController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
});

Route::get('/dashboard', [MainDashboardController::class, 'redirectByRole'])
    ->middleware(['auth', 'verified', 'force.password'])
    ->name('dashboard');

Route::middleware(['auth', 'force.password'])->group(function () {
    Route::get('/password/force-change', [ForceChangePasswordController::class, 'edit'])
        ->name('password.force-change.edit');

    Route::put('/password/force-change', [ForceChangePasswordController::class, 'update'])
        ->middleware(['throttle:password-update', 'no.repeat'])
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
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('users.store');

        Route::put('users/{user}', [AdminUserController::class, 'update'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('users.update');

        Route::patch('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('users.toggle-status');

        Route::patch('users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('users.reset-password');
        Route::get('logs', [AdminSystemLogController::class, 'index'])
            ->name('logs.index');

        Route::get('students', [AdminSchoolStudentController::class, 'index'])
            ->name('students.index');

        Route::post('students', [AdminSchoolStudentController::class, 'store'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.store');

        Route::post('students/add', [AdminSchoolStudentController::class, 'addOne'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.add');

        Route::post('students/bulk-destroy', [AdminSchoolStudentController::class, 'bulkDestroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.bulk-destroy');

        Route::post('students/accounts/bulk', [AdminSchoolStudentController::class, 'bulkCreateAccounts'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.accounts.bulk');

        Route::delete('students/clear', [AdminSchoolStudentController::class, 'clear'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.clear');

        Route::post('students/{schoolStudent}/account', [AdminSchoolStudentController::class, 'createAccount'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.account');

        Route::delete('students/{schoolStudent}', [AdminSchoolStudentController::class, 'destroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('students.destroy');

        Route::get('subjects', [AdminSubjectController::class, 'index'])
            ->name('subjects.index');

        Route::post('subjects', [AdminSubjectController::class, 'store'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('subjects.store');

        Route::post('subjects/add', [AdminSubjectController::class, 'addOne'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('subjects.add');

        Route::post('subjects/bulk-destroy', [AdminSubjectController::class, 'bulkDestroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('subjects.bulk-destroy');

        Route::delete('subjects/clear', [AdminSubjectController::class, 'clear'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('subjects.clear');

        Route::delete('subjects/{subject}', [AdminSubjectController::class, 'destroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('subjects.destroy');

        Route::get('trash', [AdminTrashController::class, 'index'])
            ->name('trash.index');

        Route::post('trash/{type}/{id}/restore', [AdminTrashController::class, 'restore'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->whereIn('type', ['student', 'subject'])
            ->whereNumber('id')
            ->name('trash.restore');

        Route::delete('trash/{type}/{id}', [AdminTrashController::class, 'forceDelete'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->whereIn('type', ['student', 'subject'])
            ->whereNumber('id')
            ->name('trash.force');

        Route::delete('trash/{type}', [AdminTrashController::class, 'empty'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->whereIn('type', ['student', 'subject'])
            ->name('trash.empty');

        Route::get('settings', [SystemSettingController::class, 'index'])
            ->name('settings.index');

        Route::put('settings', [SystemSettingController::class, 'update'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('settings.update');

        Route::patch('settings/reset-prompts', [SystemSettingController::class, 'resetPrompts'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('settings.reset-prompts');

        Route::get('permissions', [AdminPermissionController::class, 'index'])
            ->name('permissions.index');

        Route::put('permissions', [AdminPermissionController::class, 'update'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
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

        Route::get('profile/password', [TeacherProfileController::class, 'editPassword'])
            ->name('profile.password.edit');

        Route::put('profile/password', [TeacherProfileController::class, 'updatePassword'])
            ->middleware(['throttle:password-update', 'no.repeat'])
            ->name('profile.password.update');

        Route::resource('exams', TeacherExamController::class)
            ->except(['store', 'update', 'destroy']);

        Route::post('exams', [TeacherExamController::class, 'store'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.store');

        Route::post('exams/bulk-destroy', [TeacherExamController::class, 'bulkDestroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.bulk-destroy');

        Route::match(['put', 'patch'], 'exams/{exam}', [TeacherExamController::class, 'update'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.update');

        Route::delete('exams/{exam}', [TeacherExamController::class, 'destroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.destroy');

        Route::post('exams/{exam}/exam-codes', [TeacherExamCodeController::class, 'store'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.exam-codes.store');

        Route::delete('exams/{exam}/exam-codes/{examCode}', [TeacherExamCodeController::class, 'destroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.exam-codes.destroy');

        Route::post('exams/{exam}/groups', [TeacherExamGroupController::class, 'store'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.groups.store');

        Route::match(['put', 'patch'], 'exams/{exam}/groups/{examGroup}', [TeacherExamGroupController::class, 'update'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.groups.update');

        Route::delete('exams/{exam}/groups/{examGroup}', [TeacherExamGroupController::class, 'destroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exams.groups.destroy');

        Route::get('trash', [TeacherTrashController::class, 'index'])
            ->name('trash.index');

        Route::post('trash/exams/{exam}/restore', [TeacherTrashController::class, 'restore'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->whereNumber('exam')
            ->name('trash.exams.restore');

        Route::delete('trash/exams/{exam}', [TeacherTrashController::class, 'forceDelete'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->whereNumber('exam')
            ->name('trash.exams.force');

        Route::post('exam-groups/{examGroup}/publish-results', [TeacherExamGroupResultController::class, 'publish'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('exam-groups.publish-results');

        Route::post('exam-groups/{examGroup}/unpublish-results', [TeacherExamGroupResultController::class, 'unpublish'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('exam-groups.unpublish-results');

        Route::post('exam-groups/{examGroup}/send-result-notifications', [TeacherExamGroupResultController::class, 'sendNotifications'])
            ->middleware(['throttle:sensitive-actions', 'no.repeat'])
            ->name('exam-groups.send-result-notifications');

        // Lưới an toàn: nếu các URL thao tác POST ở trên bị mở bằng GET (ví dụ trợ lý AI lỡ
        // đưa thành link), chuyển hướng về trang kỳ thi kèm nhắc nhở thay vì báo lỗi 405.
        Route::get('exam-groups/{examGroup}/publish-results', [TeacherExamGroupResultController::class, 'redirectActionToExam']);
        Route::get('exam-groups/{examGroup}/unpublish-results', [TeacherExamGroupResultController::class, 'redirectActionToExam']);
        Route::get('exam-groups/{examGroup}/send-result-notifications', [TeacherExamGroupResultController::class, 'redirectActionToExam']);

        Route::get('exam-groups/{group}/reconciliation-sheet', [TeacherResultController::class, 'reconciliationSheet'])
            ->name('exam-groups.reconciliation-sheet');

        Route::get('exam-codes/{examCode}/answer-keys/edit', [TeacherAnswerKeyController::class, 'edit'])
            ->name('exam-codes.answer-keys.edit');

        Route::put('exam-codes/{examCode}/answer-keys', [TeacherAnswerKeyController::class, 'update'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exam-codes.answer-keys.update');

        Route::post('exam-codes/{examCode}/answer-keys/scan-ai', [TeacherAnswerKeyController::class, 'scanAi'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exam-codes.answer-keys.scan-ai');

        Route::post('exam-codes/{examCode}/answer-keys/import-excel', [TeacherAnswerKeyController::class, 'importExcel'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('exam-codes.answer-keys.import-excel');

        Route::get('exam-codes/{examCode}/answer-keys/excel-template', [TeacherAnswerKeyController::class, 'excelTemplate'])
            ->name('exam-codes.answer-keys.excel-template');

        Route::get('grading', [TeacherSubmissionController::class, 'index'])
            ->name('grading.index');

        Route::post('grading', [TeacherSubmissionController::class, 'store'])
            ->middleware(['throttle:grading-upload', 'no.repeat'])
            ->name('grading.store');

        // Luồng chấm tuần tự từng ảnh (tiến trình % thật).
        Route::post('grading/batch', [TeacherSubmissionController::class, 'batchStart'])
            ->middleware(['throttle:grading-upload', 'no.repeat'])
            ->name('grading.batch-start');

        // Luồng chấm nền (hàng đợi): upload ảnh -> đẩy job -> poll tiến trình.
        // Cho phép người dùng đóng trình duyệt/tắt màn hình mà không gián đoạn.
        Route::post('grading/batch/{batch}/upload', [TeacherSubmissionController::class, 'batchUpload'])
            ->middleware(['throttle:grading-image'])
            ->name('grading.batch-upload');

        Route::post('grading/batch/{batch}/dispatch', [TeacherSubmissionController::class, 'batchDispatch'])
            ->middleware(['throttle:grading-upload'])
            ->name('grading.batch-dispatch');

        Route::get('grading/batch/{batch}/status', [TeacherSubmissionController::class, 'batchStatus'])
            ->name('grading.batch-status');

        Route::post('grading/{submission}/regrade', [TeacherSubmissionController::class, 'regrade'])
            ->middleware(['throttle:grading-image'])
            ->name('grading.regrade');

        Route::put('grading/{submission}/review', [TeacherSubmissionController::class, 'review'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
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
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('assistant.rename');

        Route::get('/assistant/{conversation}', [AssistantController::class, 'index'])
            ->name('assistant.show');

        Route::post('/assistant/conversations', [AssistantController::class, 'createConversation'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('assistant.conversations.create');

        Route::delete('/assistant/{conversation}', [AssistantController::class, 'destroy'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('assistant.destroy');

        Route::patch('/assistant/{conversation}/pin', [AssistantController::class, 'togglePin'])
            ->middleware(['throttle:write-actions', 'no.repeat'])
            ->name('assistant.pin');

        Route::post('/assistant/chat', [AssistantController::class, 'chat'])
            ->middleware('throttle:ai-chat')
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
            ->middleware(['throttle:password-update', 'no.repeat'])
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
        ->middleware(['throttle:write-actions', 'no.repeat'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->middleware(['throttle:sensitive-actions', 'no.repeat'])
        ->name('profile.destroy');
});

require __DIR__ . '/auth.php';

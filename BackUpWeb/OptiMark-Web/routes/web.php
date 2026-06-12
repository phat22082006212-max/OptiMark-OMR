<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamCodeController;
use App\Http\Controllers\AnswerKeyController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\ResultController;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::middleware('auth')->prefix('dashboard')->group(function () {

    Route::get('/', function () {
        return redirect()->route('exams.index');
    })->name('dashboard');

    Route::resource('exams', ExamController::class);

    Route::post('exams/{exam}/exam-codes', [ExamCodeController::class, 'store'])->name('exam-codes.store');
    Route::delete('exam-codes/{exam_code}', [ExamCodeController::class, 'destroy'])->name('exam-codes.destroy');

    Route::get('exam-codes/{exam_code}/answer-keys/create', [AnswerKeyController::class, 'create'])->name('answer-keys.create');
    Route::post('exam-codes/{exam_code}/answer-keys', [AnswerKeyController::class, 'store'])->name('answer-keys.store');

    Route::get('/grading', [GradingController::class, 'index'])->name('grading.workspace');
    Route::post('/grading/upload', [GradingController::class, 'upload'])->name('grading.upload');

    // BỔ SUNG DÒNG NÀY ĐỂ XỬ LÝ NÚT "BẮT ĐẦU CHẤM AI"
    Route::post('/grading/process', [GradingController::class, 'processAI'])->name('grading.process');

    Route::get('/results', [ResultController::class, 'index'])->name('results.index');
    Route::put('/results/submissions/{id}', [ResultController::class, 'update'])->name('results.update');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/answer-keys/scan-ai', [AnswerKeyController::class, 'scanAi'])->name('answer-keys.scan-ai');
});

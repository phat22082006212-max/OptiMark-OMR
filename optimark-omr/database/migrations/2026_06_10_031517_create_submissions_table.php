<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained('exams')
                ->cascadeOnDelete();

            $table->foreignId('exam_code_id')
                ->constrained('exam_codes')
                ->cascadeOnDelete();

            $table->string('student_code', 50);
            $table->string('student_name', 150)->nullable();

            $table->unsignedInteger('total_questions')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->unsignedInteger('blank_count')->default(0);

            $table->decimal('score', 5, 2)->default(0);

            // Đáp án AI đọc được: {"1":"A","2":"B",...}
            $table->json('answers')->nullable();

            // Chi tiết đúng/sai/từng câu
            $table->json('result_details')->nullable();

            // Cảnh báo: tô đôi, bỏ trống, không đọc được MSSV...
            $table->json('warnings')->nullable();

            $table->foreignId('graded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('graded_at')->nullable();

            $table->timestamps();

            $table->index(['exam_id', 'exam_code_id']);
            $table->index('student_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};

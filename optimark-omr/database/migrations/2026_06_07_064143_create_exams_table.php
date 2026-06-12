<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();

            // Giảng viên tạo kỳ thi
            $table->foreignId('teacher_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('subject_name');
            $table->string('subject_code', 50);
            $table->string('class_group', 100)->nullable();

            $table->unsignedTinyInteger('credits')->default(1);
            $table->string('semester', 50)->nullable();
            $table->string('school_year', 50)->nullable();

            $table->date('exam_date')->nullable();
            $table->string('exam_shift', 50)->nullable();
            $table->string('room', 100)->nullable();

            // Số câu hỏi động: 40, 50, 60, 100...
            $table->unsignedSmallInteger('question_count')->default(40);

            // Thang điểm, mặc định 10
            $table->decimal('score_scale', 5, 2)->default(10);

            // draft, ready, grading, reviewing, completed, published, archived
            $table->string('status')->default('draft');

            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->index(['teacher_id', 'status']);
            $table->index(['subject_code', 'school_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};

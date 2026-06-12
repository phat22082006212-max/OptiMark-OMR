<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_students', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained('exams')
                ->cascadeOnDelete();

            $table->foreignId('exam_code_id')
                ->constrained('exam_codes')
                ->cascadeOnDelete();

            $table->string('student_code', 50);
            $table->string('student_name', 150)->nullable();
            $table->string('class_group', 80)->nullable();
            $table->string('sheet_number', 30)->nullable();

            $table->unsignedInteger('sort_order')->nullable();

            $table->foreignId('imported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('imported_at')->nullable();
            $table->json('extra_data')->nullable();

            $table->timestamps();

            $table->unique(['exam_code_id', 'student_code'], 'exam_students_code_unique');
            $table->index(['exam_id', 'exam_code_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_students');
    }
};

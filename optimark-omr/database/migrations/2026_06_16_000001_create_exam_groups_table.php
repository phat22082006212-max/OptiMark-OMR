<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_groups', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained('exams')
                ->cascadeOnDelete();

            $table->foreignId('exam_code_id')
                ->nullable()
                ->constrained('exam_codes')
                ->nullOnDelete();

            $table->string('group_name', 150);
            $table->string('class_code', 100)->nullable();
            $table->string('class_name', 150)->nullable();
            $table->date('exam_date')->nullable();
            $table->string('exam_shift', 50)->nullable();
            $table->string('exam_room', 100)->nullable();
            $table->unsignedInteger('student_count')->nullable();
            $table->string('note', 500)->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();

            $table->index(['exam_id', 'exam_code_id']);
            $table->index(['exam_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_groups');
    }
};

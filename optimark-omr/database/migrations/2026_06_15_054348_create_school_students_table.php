<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_students', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('sheet_number')->nullable();

            $table->string('student_code', 50)->unique();
            $table->string('student_code_key', 20)->index();

            $table->string('last_name', 120)->nullable();
            $table->string('first_name', 80)->nullable();
            $table->string('full_name', 180)->nullable();

            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();

            $table->string('class_code', 50)->nullable()->index();
            $table->string('class_name', 255)->nullable()->index();

            $table->string('admission_year', 20)->nullable();
            $table->string('cohort', 50)->nullable();
            $table->string('student_status', 80)->nullable()->index();

            $table->json('raw_data')->nullable();

            $table->foreignId('imported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('imported_at')->nullable();

            $table->timestamps();

            $table->index(['class_code', 'student_status']);
            $table->index(['class_name', 'student_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_students');
    }
};
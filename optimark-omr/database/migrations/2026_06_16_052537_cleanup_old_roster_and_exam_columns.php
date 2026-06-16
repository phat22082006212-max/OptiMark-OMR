<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('exam_students');

        $examColumns = [
            'class_group',
            'exam_date',
            'exam_shift',
            'exam_room',
            'room',
        ];

        $existingExamColumns = array_filter($examColumns, function ($column) {
            return Schema::hasColumn('exams', $column);
        });

        if (!empty($existingExamColumns)) {
            Schema::table('exams', function (Blueprint $table) use ($existingExamColumns) {
                $table->dropColumn($existingExamColumns);
            });
        }

        $examGroupColumns = [
            'class_code',
            'class_name',
            'student_count',
            'note',
        ];

        $existingExamGroupColumns = array_filter($examGroupColumns, function ($column) {
            return Schema::hasColumn('exam_groups', $column);
        });

        if (!empty($existingExamGroupColumns)) {
            Schema::table('exam_groups', function (Blueprint $table) use ($existingExamGroupColumns) {
                $table->dropColumn($existingExamGroupColumns);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('exam_students')) {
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
                $table->date('date_of_birth')->nullable();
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

        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'class_group')) {
                $table->string('class_group', 100)->nullable()->after('subject_code');
            }

            if (!Schema::hasColumn('exams', 'exam_date')) {
                $table->date('exam_date')->nullable()->after('school_year');
            }

            if (!Schema::hasColumn('exams', 'exam_shift')) {
                $table->string('exam_shift', 50)->nullable()->after('exam_date');
            }

            if (!Schema::hasColumn('exams', 'exam_room')) {
                $table->string('exam_room', 80)->nullable()->after('exam_shift');
            }

            if (!Schema::hasColumn('exams', 'room')) {
                $table->string('room', 100)->nullable()->after('lecturer_name');
            }
        });

        Schema::table('exam_groups', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_groups', 'class_code')) {
                $table->string('class_code', 100)->nullable()->after('group_name');
            }

            if (!Schema::hasColumn('exam_groups', 'class_name')) {
                $table->string('class_name', 150)->nullable()->after('class_code');
            }

            if (!Schema::hasColumn('exam_groups', 'student_count')) {
                $table->unsignedInteger('student_count')->nullable()->after('exam_room');
            }

            if (!Schema::hasColumn('exam_groups', 'note')) {
                $table->string('note', 500)->nullable()->after('student_count');
            }
        });
    }
};

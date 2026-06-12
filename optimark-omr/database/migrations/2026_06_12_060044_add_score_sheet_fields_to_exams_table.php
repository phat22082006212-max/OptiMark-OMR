<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'semester')) {
                $table->string('semester', 50)->nullable()->after('subject_name');
            }

            if (!Schema::hasColumn('exams', 'academic_year')) {
                $table->string('academic_year', 20)->nullable()->after('semester');
            }

            if (!Schema::hasColumn('exams', 'credit_count')) {
                $table->unsignedTinyInteger('credit_count')->nullable()->after('academic_year');
            }

            if (!Schema::hasColumn('exams', 'exam_date')) {
                $table->date('exam_date')->nullable()->after('credit_count');
            }

            if (!Schema::hasColumn('exams', 'exam_shift')) {
                $table->string('exam_shift', 50)->nullable()->after('exam_date');
            }

            if (!Schema::hasColumn('exams', 'exam_room')) {
                $table->string('exam_room', 80)->nullable()->after('exam_shift');
            }

            if (!Schema::hasColumn('exams', 'process_percent')) {
                $table->unsignedTinyInteger('process_percent')->nullable()->after('exam_room');
            }

            if (!Schema::hasColumn('exams', 'lecturer_name')) {
                $table->string('lecturer_name', 150)->nullable()->after('process_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $columns = [
                'semester',
                'academic_year',
                'credit_count',
                'exam_date',
                'exam_shift',
                'exam_room',
                'process_percent',
                'lecturer_name',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('exams', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
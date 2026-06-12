<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->foreignId('submission_batch_id')
                ->nullable()
                ->after('id')
                ->constrained('submission_batches')
                ->nullOnDelete();

            $table->foreignId('teacher_id')
                ->nullable()
                ->after('exam_code_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->string('sheet_number', 50)
                ->nullable()
                ->after('student_name');

            $table->string('detected_exam_code', 50)
                ->nullable()
                ->after('sheet_number');

            $table->string('original_filename', 255)
                ->nullable()
                ->after('detected_exam_code');

            $table->string('original_image_path', 500)
                ->nullable()
                ->after('original_filename');

            $table->string('aligned_image_path', 500)
                ->nullable()
                ->after('original_image_path');

            $table->string('annotated_image_path', 500)
                ->nullable()
                ->after('aligned_image_path');

            $table->unsignedInteger('multiple_count')
                ->default(0)
                ->after('blank_count');

            $table->string('status', 30)
                ->default('graded')
                ->after('score');

            $table->index(['submission_batch_id', 'status']);
            $table->index(['teacher_id', 'status']);
            $table->index('detected_exam_code');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['submission_batch_id', 'status']);
            $table->dropIndex(['teacher_id', 'status']);
            $table->dropIndex(['detected_exam_code']);

            $table->dropForeign(['submission_batch_id']);
            $table->dropForeign(['teacher_id']);

            $table->dropColumn([
                'submission_batch_id',
                'teacher_id',
                'sheet_number',
                'detected_exam_code',
                'original_filename',
                'original_image_path',
                'aligned_image_path',
                'annotated_image_path',
                'multiple_count',
                'status',
            ]);
        });
    }
};

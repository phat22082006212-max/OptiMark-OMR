<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_artifacts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('submission_id')
                ->constrained('submissions')
                ->cascadeOnDelete();

            $table->string('artifact_type', 50);
            // original, aligned, annotated, contact_sheet,
            // student_id_crop, exam_code_crop, sheet_number_crop,
            // answer_col_1, answer_col_2, ...

            $table->string('file_path', 500);

            $table->unsignedInteger('sort_order')->default(0);

            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['submission_id', 'artifact_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_artifacts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('answer_keys', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('exam_code_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('question_number');

            // A/B/C/D
            $table->char('correct_option', 1);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['exam_code_id', 'question_number']);
            $table->index(['exam_id', 'exam_code_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_keys');
    }
};

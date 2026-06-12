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
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_code_id')->constrained('exam_codes')->cascadeOnDelete();
            $table->integer('question_number');
            $table->char('correct_option', 1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_keys');
    }
};

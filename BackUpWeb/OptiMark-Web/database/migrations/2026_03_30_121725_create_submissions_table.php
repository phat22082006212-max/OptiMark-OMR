<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_code_id')->nullable()->constrained('exam_codes')->nullOnDelete();
            $table->string('image_path');
            $table->string('result_image_path')->nullable();
            $table->integer('total_correct')->default(0);
            $table->integer('total_wrong')->default(0);
            $table->double('midterm_score')->nullable();
            $table->double('score')->default(0);
            $table->integer('sheet_count')->default(1);
            $table->string('note')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};

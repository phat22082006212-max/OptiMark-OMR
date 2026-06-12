<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_review_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('submission_id')
                ->constrained('submissions')
                ->cascadeOnDelete();

            $table->foreignId('reviewed_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->json('before_answers')->nullable();
            $table->json('after_answers')->nullable();

            $table->json('changed_questions')->nullable();

            $table->text('note')->nullable();

            $table->string('ip_address', 80)->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->timestamps();

            $table->index(['submission_id', 'created_at']);
            $table->index(['reviewed_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_review_logs');
    }
};

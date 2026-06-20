<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_assistant_conversations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('teacher_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title', 160)->nullable();

            $table->boolean('is_pinned')
                ->default(false);

            $table->timestamp('pinned_at')
                ->nullable();

            $table->timestamp('last_message_at')
                ->nullable();

            $table->timestamps();

            $table->index(['teacher_id', 'is_pinned']);
            $table->index(['teacher_id', 'last_message_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assistant_conversations');
    }
};

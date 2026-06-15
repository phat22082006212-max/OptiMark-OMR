<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_logs')) {
            return;
        }

        Schema::create('system_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('username')->nullable();
            $table->string('role_name')->nullable();

            $table->string('action_group', 80);
            $table->string('action_name', 120);

            $table->string('entity_type', 120)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();

            $table->text('description')->nullable();

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->string('ip_address', 80)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('method', 12)->nullable();
            $table->text('url')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['action_group', 'action_name']);
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_logs');
    }
};

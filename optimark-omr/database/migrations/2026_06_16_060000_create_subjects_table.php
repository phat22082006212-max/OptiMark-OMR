<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('subject_code', 50)->unique();
            $table->string('subject_name');
            $table->string('short_name')->nullable();
            $table->unsignedTinyInteger('credit_count')->nullable();
            $table->string('department_code', 50)->nullable();
            $table->string('department_name')->nullable();
            $table->string('unit_code', 50)->nullable()->index();
            $table->string('unit_name')->nullable();
            $table->json('raw_data')->nullable();
            $table->foreignId('imported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};

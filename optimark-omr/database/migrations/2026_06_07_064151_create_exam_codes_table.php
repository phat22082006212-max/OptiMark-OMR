<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_codes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained()
                ->cascadeOnDelete();

            // VD: 101, 102, 999
            $table->string('code', 20);

            $table->text('note')->nullable();

            $table->timestamps();

            $table->unique(['exam_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_codes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_queue_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0); // thứ tự ảnh trong đợt
            $table->string('image_path');                    // ảnh tạm trên disk 'local'
            $table->string('original_filename');
            $table->string('mime_type')->nullable();
            // pending | processing | done | error
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('submission_id')->nullable(); // bài đã chấm (nếu có)
            $table->timestamps();

            $table->index(['submission_batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_queue_items');
    }
};

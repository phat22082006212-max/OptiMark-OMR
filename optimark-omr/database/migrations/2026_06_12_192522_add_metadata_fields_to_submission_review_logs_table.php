<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submission_review_logs', function (Blueprint $table) {
            $table->json('before_meta')->nullable()->after('changed_questions');
            $table->json('after_meta')->nullable()->after('before_meta');
            $table->json('metadata_changes')->nullable()->after('after_meta');
        });
    }

    public function down(): void
    {
        Schema::table('submission_review_logs', function (Blueprint $table) {
            $table->dropColumn([
                'before_meta',
                'after_meta',
                'metadata_changes',
            ]);
        });
    }
};

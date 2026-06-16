<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_groups', function (Blueprint $table) {
            $table->timestamp('results_published_at')->nullable()->after('status');
            $table->foreignId('results_published_by')
                ->nullable()
                ->after('results_published_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('result_notification_sent_at')->nullable()->after('results_published_by');
            $table->unsignedInteger('result_notification_count')->default(0)->after('result_notification_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('exam_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('results_published_by');
            $table->dropColumn([
                'results_published_at',
                'result_notification_sent_at',
                'result_notification_count',
            ]);
        });
    }
};

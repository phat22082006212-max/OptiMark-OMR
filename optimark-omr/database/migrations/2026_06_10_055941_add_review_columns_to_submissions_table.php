<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->json('final_answers')
                ->nullable()
                ->after('answers');

            $table->json('manual_overrides')
                ->nullable()
                ->after('final_answers');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->after('graded_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')
                ->nullable()
                ->after('reviewed_by');

            $table->index(['reviewed_by', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['reviewed_by', 'reviewed_at']);
            $table->dropForeign(['reviewed_by']);

            $table->dropColumn([
                'final_answers',
                'manual_overrides',
                'reviewed_by',
                'reviewed_at',
            ]);
        });
    }
};

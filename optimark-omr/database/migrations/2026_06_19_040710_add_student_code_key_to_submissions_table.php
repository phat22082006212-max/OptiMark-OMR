<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('submissions', 'student_code_key')) {
                $table->string('student_code_key', 20)
                    ->nullable()
                    ->after('student_code')
                    ->index();
            }
        });

        if (Schema::hasColumn('submissions', 'student_code_key')) {
            DB::table('submissions')
                ->whereNull('student_code_key')
                ->whereNotNull('student_code')
                ->orderBy('id')
                ->chunkById(200, function ($submissions) {
                    foreach ($submissions as $submission) {
                        $key = preg_replace('/\D+/', '', (string) $submission->student_code);

                        if (strlen($key) === 11 && str_starts_with($key, '2')) {
                            $key = substr($key, 1);
                        }

                        DB::table('submissions')
                            ->where('id', $submission->id)
                            ->update([
                                'student_code_key' => $key !== '' ? $key : null,
                            ]);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            if (Schema::hasColumn('submissions', 'student_code_key')) {
                $table->dropIndex(['student_code_key']);
                $table->dropColumn('student_code_key');
            }
        });
    }
};

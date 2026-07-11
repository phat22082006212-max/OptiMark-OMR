<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tự chốt các đợt chấm bị treo (chỉ chạy nếu đã bật scheduler: `* * * * * php artisan schedule:run`).
Schedule::command('grading:finalize-stale')->everyFiveMinutes()->withoutOverlapping();

<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applyConfiguredTimezone();

        if (
            app()->environment('local') &&
            str_contains((string) config('app.url'), 'ngrok-free')
        ) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }

    private function applyConfiguredTimezone(): void
    {
        $timezone = (string) config('app.timezone', 'UTC');

        try {
            if (Schema::hasTable('system_settings')) {
                $configuredTimezone = trim((string) SystemSetting::getValue('default_timezone', $timezone));

                if ($configuredTimezone !== '' && in_array($configuredTimezone, timezone_identifiers_list(), true)) {
                    $timezone = $configuredTimezone;
                }
            }
        } catch (Throwable) {
            // Keep the configured fallback while migrations/database are unavailable.
        }

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
    }
}

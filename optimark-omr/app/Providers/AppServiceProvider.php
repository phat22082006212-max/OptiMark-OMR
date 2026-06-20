<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        if (
            app()->environment('local') &&
            str_contains((string) config('app.url'), 'ngrok-free')
        ) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }
}

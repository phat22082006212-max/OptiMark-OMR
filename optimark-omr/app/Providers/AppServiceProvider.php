<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    private const TOO_FAST_MESSAGE = 'Bạn thao tác quá nhanh, vui lòng thử lại sau vài giây.';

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
        $this->configureRateLimiters();

        if (
            app()->environment('local') &&
            str_contains((string) config('app.url'), 'ngrok-free')
        ) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }

    private function configureRateLimiters(): void
    {
        $this->rateLimiter('write-actions', 30);
        $this->rateLimiter('sensitive-actions', 10);
        $this->rateLimiter('ai-chat', 12);
        $this->rateLimiter('grading-upload', 6);
        $this->rateLimiter('password-update', 5);
    }

    private function rateLimiter(string $name, int $maxAttempts): void
    {
        RateLimiter::for($name, function (Request $request) use ($maxAttempts) {
            return Limit::perMinute($maxAttempts)
                ->by($this->rateLimitKey($request))
                ->response(fn (Request $request, array $headers) => $this->tooManyRequestsResponse($request, $headers));
        });
    }

    private function rateLimitKey(Request $request): string
    {
        $userId = $request->user()?->getAuthIdentifier();

        return $userId !== null
            ? 'user:' . $userId
            : 'ip:' . ($request->ip() ?? 'unknown');
    }

    private function tooManyRequestsResponse(Request $request, array $headers)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::TOO_FAST_MESSAGE,
            ], 429, $headers);
        }

        return back()
            ->with('warning', self::TOO_FAST_MESSAGE)
            ->withHeaders($headers);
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
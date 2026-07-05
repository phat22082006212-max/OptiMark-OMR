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
        $this->forceHttpsWhenNeeded();
    }

    private function forceHttpsWhenNeeded(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $request = request();
        $host = (string) $request->getHost();
        $appUrl = (string) config('app.url');

        // Header scheme do reverse proxy (nginx/cloudflare/ngrok) chuyển tiếp.
        // Chỉ đọc để quyết định scheme của URL sinh ra, không tin host/IP nên rủi ro thấp.
        $forwardedProto = strtolower((string) (
            $request->headers->get('X-Forwarded-Proto')
            ?: $request->headers->get('X-Forwarded-Protocol')
            ?: ''
        ));

        // Chỉ ép HTTPS khi đang phục vụ qua HTTPS thật hoặc qua proxy/tunnel HTTPS.
        // Không dùng trustProxies('*') nên không tin các header IP/host giả mạo được.
        $behindHttpsTunnel = $request->isSecure()
            || $forwardedProto === 'https'
            || str_contains($host, 'ngrok')
            || str_contains($host, 'trycloudflare')
            || str_starts_with($appUrl, 'https://');

        if (! $behindHttpsTunnel) {
            return;
        }

        URL::forceScheme('https');

        if ($host !== '') {
            URL::forceRootUrl('https://' . $host);
        } elseif (str_contains($appUrl, 'ngrok')) {
            URL::forceRootUrl(preg_replace('#^http://#', 'https://', $appUrl));
        }
    }

    private function configureRateLimiters(): void
    {
        $this->registerGlobalLimiter();
        $this->rateLimiter('write-actions', 30);
        $this->rateLimiter('sensitive-actions', 10);
        $this->rateLimiter('ai-chat', 12);
        $this->rateLimiter('grading-upload', 6);
        // Chấm tuần tự gửi từng ảnh -> nhiều request hơn, nới trần cho phù hợp.
        $this->rateLimiter('grading-image', 200);
        $this->rateLimiter('password-update', 5);
    }

    private function registerGlobalLimiter(): void
    {
        // Trần request toàn hệ thống cho mỗi người dùng/IP để chặn spam/flood.
        // Mỗi route nhạy cảm vẫn có throttle riêng (chặt hơn) đứng phía trong.
        RateLimiter::for('global', function (Request $request) {
            return Limit::perMinute(300)
                ->by($this->rateLimitKey($request))
                ->response(fn (Request $request, array $headers) => $this->globalThrottleResponse($request, $headers));
        });
    }

    private function globalThrottleResponse(Request $request, array $headers)
    {
        $message = 'Bạn đang gửi quá nhiều yêu cầu. Vui lòng chậm lại trong giây lát.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $message], 429, $headers);
        }

        return response()->view('errors.429', ['message' => $message], 429)->withHeaders($headers);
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
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventRepeatedRequests
{
    private const MESSAGE = 'Bạn thao tác quá nhanh, vui lòng thử lại sau vài giây.';
    private const LOCK_SECONDS = 2;

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'mat_khau',
        'token',
        'remember_token',
        'reset_token',
        'api_key',
        'apikey',
        'secret',
        'client_secret',
        'private_key',
        'anthropic_api_key',
        'claude_api_key',
        'openai_api_key',
        'authorization',
        'cookie',
        'session',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isMethod('POST')
            && !$request->isMethod('PUT')
            && !$request->isMethod('PATCH')
            && !$request->isMethod('DELETE')) {
            return $next($request);
        }

        // Chỉ kiểm tra một lần cho mỗi request, kể cả khi middleware vừa áp ở web group
        // vừa áp ở route (tránh tự khoá chính mình do chạy 2 lần).
        if ($request->attributes->get('no_repeat_handled')) {
            return $next($request);
        }

        $request->attributes->set('no_repeat_handled', true);

        $key = $this->cacheKey($request);

        if (!Cache::add($key, true, now()->addSeconds(self::LOCK_SECONDS))) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => self::MESSAGE,
                ], 429);
            }

            return back()->with('warning', self::MESSAGE);
        }

        return $next($request);
    }

    private function cacheKey(Request $request): string
    {
        $userKey = $request->user()?->getAuthIdentifier();
        $actor = $userKey !== null ? 'user:' . $userKey : 'ip:' . ($request->ip() ?? 'unknown');
        $route = $request->route()?->getName() ?: $request->path();
        $payload = $this->sanitizedPayload($request->all());
        $payloadHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        return 'no-repeat:' . hash('sha256', implode('|', [
            $actor,
            $request->method(),
            $route,
            $payloadHash,
        ]));
    }

    private function sanitizedPayload(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && $this->isIgnoredKey($key)) {
            return null;
        }

        if ($value instanceof UploadedFile) {
            return [
                'upload' => true,
                'name_hash' => hash('sha256', (string) $value->getClientOriginalName()),
                'size' => $value->getSize(),
                'mime' => $value->getClientMimeType(),
            ];
        }

        if (is_array($value)) {
            $sanitized = [];

            foreach ($value as $childKey => $childValue) {
                $sanitized[$childKey] = $this->sanitizedPayload(
                    $childValue,
                    is_string($childKey) ? $childKey : null
                );
            }

            ksort($sanitized);

            return $sanitized;
        }

        if (is_object($value)) {
            return '[OBJECT]';
        }

        return $value;
    }

    private function isIgnoredKey(string $key): bool
    {
        if ($key === '_token' || $key === '_method') {
            return true;
        }

        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $key) ?? $key);

        foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
            $sensitive = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $sensitiveKey) ?? $sensitiveKey);

            if ($normalized === $sensitive) {
                return true;
            }
        }

        return str_contains($normalized, 'password')
            || str_contains($normalized, 'matkhau')
            || str_contains($normalized, 'apikey')
            || str_contains($normalized, 'secret')
            || str_contains($normalized, 'privatekey')
            || str_contains($normalized, 'authorization')
            || str_contains($normalized, 'cookie')
            || str_contains($normalized, 'session')
            || str_ends_with($normalized, 'token');
    }
}
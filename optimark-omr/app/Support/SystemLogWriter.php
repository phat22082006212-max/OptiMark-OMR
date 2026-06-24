<?php

namespace App\Support;

use App\Models\SystemLog;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SystemLogWriter
{
    private const FILTERED = '[FILTERED]';
    private const MAX_STRING_LENGTH = 5000;
    private const MAX_DESCRIPTION_LENGTH = 2000;
    private const MAX_USER_AGENT_LENGTH = 500;
    private const MAX_DEPTH = 8;

    /**
     * Keys are normalized to lowercase alphanumeric before comparison.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'passwordconfirmation',
        'currentpassword',
        'newpassword',
        'matkhau',
        'token',
        'remembertoken',
        'resettoken',
        'apikey',
        'secret',
        'clientsecret',
        'privatekey',
        'anthropicapikey',
        'claudeapikey',
        'openaiapikey',
        'authorization',
        'cookie',
        'session',
    ];

    public static function write(
        string $actionGroup,
        string $actionName,
        ?string $description = null,
        ?Model $entity = null,
        array $oldValues = [],
        array $newValues = []
    ): void {
        try {
            $user = Auth::user();
            $request = request();

            $roleName = $user?->roles?->pluck('display_name')->first()
                ?? $user?->roles?->pluck('name')->first();

            SystemLog::query()->create([
                'user_id' => $user?->id,
                'username' => self::sanitizeScalar($user?->name ?? $user?->email, self::MAX_STRING_LENGTH),
                'role_name' => self::sanitizeScalar($roleName, self::MAX_STRING_LENGTH),

                'action_group' => self::sanitizeScalar($actionGroup, self::MAX_STRING_LENGTH),
                'action_name' => self::sanitizeScalar($actionName, self::MAX_STRING_LENGTH),

                'entity_type' => $entity ? get_class($entity) : null,
                'entity_id' => $entity?->getKey(),

                'description' => self::sanitizeText($description, self::MAX_DESCRIPTION_LENGTH),

                'old_values' => $oldValues ? self::sanitizeValue($oldValues) : null,
                'new_values' => $newValues ? self::sanitizeValue($newValues) : null,

                'ip_address' => $request?->ip(),
                'user_agent' => self::sanitizeText($request?->userAgent(), self::MAX_USER_AGENT_LENGTH),
                'method' => $request?->method(),
                'url' => self::sanitizeUrl($request?->fullUrl()),

                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Khong de loi ghi log lam hong nghiep vu chinh.
        }
    }

    private static function sanitizeValue(mixed $value, ?string $key = null, int $depth = 0): mixed
    {
        if ($key !== null && self::isSensitiveKey($key)) {
            return self::FILTERED;
        }

        if ($depth >= self::MAX_DEPTH) {
            return '[TRUNCATED_DEPTH]';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif (is_object($value)) {
            $value = method_exists($value, 'toArray') ? $value->toArray() : get_object_vars($value);
        }

        if (is_array($value)) {
            $sanitized = [];

            foreach ($value as $childKey => $childValue) {
                $sanitized[$childKey] = self::sanitizeValue(
                    $childValue,
                    is_string($childKey) ? $childKey : null,
                    $depth + 1
                );
            }

            return $sanitized;
        }

        return self::sanitizeScalar($value, self::MAX_STRING_LENGTH);
    }

    private static function sanitizeScalar(mixed $value, int $maxLength): mixed
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        $text = self::sanitizeText((string) $value, $maxLength);

        return $text;
    }

    private static function sanitizeText(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/(authorization\s*[:=]\s*)(bearer\s+)?[^\s,;]+/i', '$1$2' . self::FILTERED, $value) ?? $value;
        $value = preg_replace('/(cookie\s*[:=]\s*)[^\r\n]+/i', '$1' . self::FILTERED, $value) ?? $value;
        $value = preg_replace(
            '/((?:password|password_confirmation|current_password|new_password|mat_khau|token|remember_token|reset_token|api_key|apikey|secret|client_secret|private_key|anthropic_api_key|claude_api_key|openai_api_key|session)\s*[:=]\s*)([^\s,;&]+)/i',
            '$1' . self::FILTERED,
            $value
        ) ?? $value;

        return self::truncate($value, $maxLength);
    }

    private static function sanitizeUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return self::sanitizeText($url, self::MAX_STRING_LENGTH);
        }

        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
            $parts['query'] = http_build_query(self::sanitizeValue($query));
        }

        return self::truncate(self::buildUrl($parts), self::MAX_STRING_LENGTH);
    }

    private static function buildUrl(array $parts): string
    {
        $url = '';

        if (isset($parts['scheme'])) {
            $url .= $parts['scheme'] . '://';
        }

        if (isset($parts['user'])) {
            $url .= self::FILTERED;

            if (isset($parts['pass'])) {
                $url .= ':' . self::FILTERED;
            }

            $url .= '@';
        }

        $url .= $parts['host'] ?? '';

        if (isset($parts['port'])) {
            $url .= ':' . $parts['port'];
        }

        $url .= $parts['path'] ?? '';

        if (isset($parts['query']) && $parts['query'] !== '') {
            $url .= '?' . $parts['query'];
        }

        if (isset($parts['fragment'])) {
            $url .= '#' . $parts['fragment'];
        }

        return $url;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $key) ?? $key);

        if (in_array($normalized, self::SENSITIVE_KEYS, true)) {
            return true;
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

    private static function truncate(string $value, int $maxLength): string
    {
        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength) . '...[TRUNCATED]';
    }
}
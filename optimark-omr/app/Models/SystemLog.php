<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'username',
        'role_name',
        'action_group',
        'action_name',
        'entity_type',
        'entity_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'method',
        'url',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    private const SENSITIVE_KEYWORDS = [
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function oldValuesForDisplay(): string
    {
        return self::formatSafeValue($this->old_values);
    }

    public function newValuesForDisplay(): string
    {
        return self::formatSafeValue($this->new_values);
    }

    public function urlForDisplay(): string
    {
        $value = self::sanitizeForDisplay($this->url);

        return is_string($value) && trim($value) !== '' ? $value : '--';
    }

    public function userAgentForDisplay(): string
    {
        $value = self::sanitizeForDisplay($this->user_agent);

        return is_string($value) && trim($value) !== '' ? $value : '--';
    }

    public static function formatSafeValue(mixed $value): string
    {
        $safe = self::sanitizeForDisplay($value);

        if ($safe === null || $safe === '' || $safe === []) {
            return 'Không có dữ liệu';
        }

        $json = json_encode(
            $safe,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        return $json ?: 'Không có dữ liệu';
    }

    public static function sanitizeForDisplay(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_object($value)) {
            return self::sanitizeForDisplay((array) $value);
        }

        if (is_array($value)) {
            $safe = [];

            foreach ($value as $key => $item) {
                $keyText = (string) $key;

                if (self::isSensitiveKey($keyText)) {
                    $safe[$key] = '[FILTERED]';
                    continue;
                }

                $safe[$key] = self::sanitizeForDisplay($item);
            }

            return $safe;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return self::sanitizeForDisplay($decoded);
            }

            return self::sanitizeText($value);
        }

        return $value;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        foreach (self::SENSITIVE_KEYWORDS as $keyword) {
            if (str_contains($key, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private static function sanitizeText(string $text): string
    {
        $safe = $text;

        foreach (self::SENSITIVE_KEYWORDS as $keyword) {
            $pattern = '/(' . preg_quote($keyword, '/') . '\s*[=:]\s*)([^&\s,"\'}]+)/i';
            $safe = preg_replace($pattern, '$1[FILTERED]', $safe) ?? $safe;
        }

        if (mb_strlen($safe) > 4000) {
            return mb_substr($safe, 0, 4000) . '...';
        }

        return $safe;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
        'description',
        'updated_by',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = Cache::rememberForever('system_settings_map', function () {
            return self::query()
                ->pluck('value', 'key')
                ->toArray();
        });

        // Quan trọng: nếu key có tồn tại nhưng value = '' thì vẫn trả về '',
        // không được fallback về default.
        return array_key_exists($key, $settings)
            ? $settings[$key]
            : $default;
    }

    public static function setValue(
        string $key,
        mixed $value,
        string $group = 'general',
        string $type = 'string',
        ?string $description = null,
        ?int $updatedBy = null
    ): void {
        $storedValue = is_bool($value)
            ? ($value ? '1' : '0')
            : (is_null($value) ? '' : (string) $value);

        self::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $storedValue,
                'type' => $type,
                'description' => $description,
                'updated_by' => $updatedBy,
            ]
        );

        self::clearSettingCache();
    }

    public static function boolValue(string $key, bool $default = false): bool
    {
        $value = self::getValue($key, $default ? '1' : '0');

        return in_array((string) $value, ['1', 'true', 'on', 'yes'], true);
    }

    public static function clearSettingCache(): void
    {
        Cache::forget('system_settings_map');

        try {
            if (Schema::hasTable('cache')) {
                DB::table('cache')
                    ->where('key', 'like', '%system_settings_map%')
                    ->delete();
            }
        } catch (\Throwable) {
            // Bỏ qua lỗi cache để không làm hỏng thao tác lưu cấu hình.
        }
    }
}

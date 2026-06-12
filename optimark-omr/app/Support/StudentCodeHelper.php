<?php

namespace App\Support;

class StudentCodeHelper
{
    public static function digitsOnly(?string $value): string
    {
        $value = strtoupper(trim((string) $value));

        if ($value === '' || str_starts_with($value, 'UNKNOWN')) {
            return '';
        }

        return preg_replace('/\D/', '', $value) ?: '';
    }

    public static function matchKey(?string $studentCode): string
    {
        $digits = self::digitsOnly($studentCode);

        if (strlen($digits) < 10) {
            return '';
        }

        return substr($digits, -10);
    }

    public static function displayOnSheet(?string $studentCode): string
    {
        return self::matchKey($studentCode);
    }
}

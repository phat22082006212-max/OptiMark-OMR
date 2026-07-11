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
        // MSSV còn ký tự "?" nghĩa là AI đọc chưa chắc chắn một vài cột số.
        // Không dùng để ghép sinh viên để tránh ghép nhầm sang MSSV khác.
        if (str_contains((string) $studentCode, '?')) {
            return '';
        }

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

<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Нормализовать номер телефона в формат +7XXXXXXXXXX.
     */
    public static function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', trim($raw));
        if ($digits === null || $digits === '') {
            return null;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
            $digits = '7'.substr($digits, 1);
        } elseif (strlen($digits) === 10) {
            $digits = '7'.$digits;
        }

        if (strlen($digits) !== 11 || ! str_starts_with($digits, '7')) {
            return null;
        }

        return '+'.$digits;
    }

    /**
     * Отформатировать нормализованный номер для отображения: +7 (701) 123-45-67.
     */
    public static function format(?string $normalized): string
    {
        if (! $normalized) {
            return '';
        }

        $digits = preg_replace('/\D/', '', $normalized);
        if (strlen($digits) === 11 && str_starts_with($digits, '7')) {
            return sprintf(
                '+7 (%s) %s-%s-%s',
                substr($digits, 1, 3),
                substr($digits, 4, 3),
                substr($digits, 7, 2),
                substr($digits, 9, 2)
            );
        }

        return $normalized;
    }
}

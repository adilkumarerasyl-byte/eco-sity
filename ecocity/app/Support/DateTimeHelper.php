<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class DateTimeHelper
{
    public static function formatAlmaty(?CarbonInterface $dt, string $format = 'd.m.Y H:i'): string
    {
        if (! $dt) {
            return '';
        }

        return $dt->copy()->setTimezone(config('ecocity.display_timezone', 'Asia/Almaty'))->format($format);
    }

    public static function formatInputAlmaty(?CarbonInterface $dt): string
    {
        return self::formatAlmaty($dt, 'Y-m-d\TH:i');
    }

    public static function parseAlmatyToUtc(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        return Carbon::parse($value, config('ecocity.display_timezone', 'Asia/Almaty'))->setTimezone('UTC');
    }
}

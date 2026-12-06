<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class Clock
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Jakarta');
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    public static function todayString(): string
    {
        return self::today()->toDateString();
    }
}

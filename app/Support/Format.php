<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class Format
{
    private const MONTHS_LONG = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const MONTHS_SHORT = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    private const DAYS_LONG = [
        0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
        4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
    ];

    public static function rupiah(int|float $value, bool $sign = false): string
    {
        $n = (int) round($value);
        $abs = number_format(abs($n), 0, ',', '.');
        if ($n < 0) {
            return "−Rp{$abs}";
        }

        return ($sign && $n > 0 ? '+' : '')."Rp{$abs}";
    }

    public static function number(int|float $value): string
    {
        return number_format((int) round($value), 0, ',', '.');
    }

    public static function rupiahShort(int|float $value): string
    {
        $n = (int) round($value);
        if (abs($n) >= 1_000_000) {
            $jt = $n / 1_000_000;
            $dec = abs($jt) >= 100 ? 0 : 1;
            $formatted = rtrim(rtrim(number_format($jt, $dec, ',', '.'), '0'), ',');

            return "Rp{$formatted} jt";
        }
        if (abs($n) >= 1_000) {
            return 'Rp'.number_format((int) round($n / 1000), 0, ',', '.').' rb';
        }

        return "Rp{$n}";
    }

    public static function toDate(CarbonImmutable|string $d): CarbonImmutable
    {
        if ($d instanceof CarbonImmutable) {
            return $d->startOfDay();
        }

        return CarbonImmutable::parse($d, 'Asia/Jakarta')->startOfDay();
    }

    public static function date(CarbonImmutable|string $d): string
    {
        $dt = self::toDate($d);

        return $dt->day.' '.self::MONTHS_SHORT[$dt->month].' '.$dt->year;
    }

    public static function dateShort(CarbonImmutable|string $d): string
    {
        $dt = self::toDate($d);

        return $dt->day.' '.self::MONTHS_SHORT[$dt->month];
    }

    public static function dateLong(CarbonImmutable|string $d): string
    {
        $dt = self::toDate($d);

        return self::DAYS_LONG[$dt->dayOfWeek].', '.self::date($dt);
    }

    public static function month(CarbonImmutable|string $d): string
    {
        $dt = self::toDate($d);

        return self::MONTHS_LONG[$dt->month].' '.$dt->year;
    }

    public static function monthShort(CarbonImmutable|string $d): string
    {
        $dt = self::toDate($d);

        return self::MONTHS_SHORT[$dt->month].' '.$dt->year;
    }

    public static function monthName(CarbonImmutable|string $d): string
    {
        $dt = self::toDate($d);

        return self::MONTHS_LONG[$dt->month];
    }

    /**
     * @return array{label: string, days: int, tone: 'late'|'soon'|'normal'}
     */
    public static function relativeDue(CarbonImmutable|string $due, CarbonImmutable|string $today, int $soonDays = 7): array
    {
        $days = (int) self::toDate($today)->diffInDays(self::toDate($due), false);
        if ($days < 0) {
            return ['label' => 'Telat '.abs($days).' hari', 'days' => $days, 'tone' => 'late'];
        }
        if ($days === 0) {
            return ['label' => 'Jatuh tempo hari ini', 'days' => 0, 'tone' => 'soon'];
        }
        if ($days === 1) {
            return ['label' => 'Besok jatuh tempo', 'days' => 1, 'tone' => 'soon'];
        }

        return [
            'label' => "{$days} hari lagi",
            'days' => $days,
            'tone' => $days <= $soonDays ? 'soon' : 'normal',
        ];
    }

    public static function ago(CarbonImmutable|string $dt, ?CarbonImmutable $now = null): string
    {
        $target = $dt instanceof CarbonImmutable ? $dt : CarbonImmutable::parse($dt, 'Asia/Jakarta');
        $ref = $now ?? Clock::now();
        $diffMin = (int) round($target->diffInMinutes($ref, false));
        if ($diffMin < 1) {
            return 'baru saja';
        }
        if ($diffMin < 60) {
            return "{$diffMin} mnt lalu";
        }
        $h = (int) round($diffMin / 60);
        if ($h < 24) {
            return "{$h} jam lalu";
        }
        $d = (int) round($h / 24);
        if ($d < 7) {
            return "{$d} hari lalu";
        }

        return self::date($target);
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $parts = array_values(array_filter($parts));
        if (count($parts) === 0) {
            return '?';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1));
    }

    public static function shortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $parts = array_values(array_filter($parts));
        if (count($parts) < 2) {
            return $parts[0] ?? '';
        }

        return $parts[0].' '.mb_substr($parts[1], 0, 1).'.';
    }

    public static function greeting(?int $hour = null): string
    {
        $h = $hour ?? Clock::now()->hour;
        if ($h < 11) {
            return 'Selamat pagi';
        }
        if ($h < 15) {
            return 'Selamat siang';
        }
        if ($h < 18) {
            return 'Selamat sore';
        }

        return 'Selamat malam';
    }

    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($digits) < 8) {
            return $phone;
        }

        return substr($digits, 0, 4).' •••• '.substr($digits, -4);
    }

    public static function groupDigits(string $value, int $size = 4): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        return trim(chunk_split($digits, $size, ' '));
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return preg_replace('/^62/', '0', $digits) ?? $digits;
    }

    /**
     * Kode aktivasi 8 karakter tanpa huruf yang mirip (O/0, I/1).
     */
    public static function generateActivationCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $len = strlen($alphabet);
        $out = '';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, $len - 1)];
        }

        return $out;
    }
}

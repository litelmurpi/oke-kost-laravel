<?php

namespace App\Services;

use App\Models\Contract;
use Carbon\CarbonImmutable;

/**
 * Perhitungan jadwal kontrak & periode sewa.
 * Selalu dihitung dari start_date asli agar tanggal tidak bergeser (mis. 31 Jan -> 28 Feb -> 31 Mar).
 */
class ContractSchedule
{
    public function periodStart(CarbonImmutable $startDate, int $index, int $cycleMonths): CarbonImmutable
    {
        return $startDate->startOfDay()->addMonthsNoOverflow($index * $cycleMonths);
    }

    public function periodEnd(CarbonImmutable $startDate, int $index, int $cycleMonths): CarbonImmutable
    {
        return $startDate->startOfDay()->addMonthsNoOverflow(($index + 1) * $cycleMonths)->subDay();
    }

    public function contractEnd(Contract $c): CarbonImmutable
    {
        return $c->start_date->startOfDay()->addMonthsNoOverflow($c->term_months)->subDay();
    }

    public function periodCount(Contract $c): int
    {
        return (int) ceil($c->term_months / $c->cycle_months);
    }

    public function issueDateFor(CarbonImmutable $due, int $reminderDays, ?CarbonImmutable $notBefore = null): CarbonImmutable
    {
        $d = $due->startOfDay()->subDays($reminderDays);
        if ($notBefore && $d->lt($notBefore->startOfDay())) {
            return $notBefore->startOfDay();
        }

        return $d;
    }

    public function daysBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) $from->startOfDay()->diffInDays($to->startOfDay(), false);
    }

    public function currentPeriodIndex(Contract $c, CarbonImmutable $today): int
    {
        $t = $today->startOfDay();
        if ($t->lt($c->start_date->startOfDay())) {
            return -1;
        }
        $n = $this->periodCount($c);
        for ($i = $n - 1; $i >= 0; $i--) {
            if ($this->periodStart($c->start_date, $i, $c->cycle_months)->lte($t)) {
                return $i;
            }
        }

        return 0;
    }

    public function contractPhase(Contract $c, CarbonImmutable $today): string
    {
        if ($c->status === 'ended') {
            return 'ended';
        }
        $t = $today->startOfDay();
        if ($t->lt($c->start_date->startOfDay())) {
            return 'upcoming';
        }
        $end = $this->contractEnd($c);
        if ($t->gt($end)) {
            return 'expired';
        }
        if ($this->daysBetween($t, $end) <= 30) {
            return 'ending';
        }

        return 'running';
    }

    /** @return int[] */
    public function termOptions(int $cycle): array
    {
        return array_values(array_filter([1, 3, 6, 12], fn (int $m) => $m >= $cycle && $m % $cycle === 0));
    }

    public function cycleLabel(int $cycle): string
    {
        return $cycle === 1 ? 'Bulanan' : "Per {$cycle} bulan";
    }

    public function termLabel(int $months): string
    {
        return $months === 12 ? '1 tahun' : "{$months} bulan";
    }
}

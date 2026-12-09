<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class RunBilling extends Command
{
    protected $signature = 'billing:run {--date= : Tanggal simulasi YYYY-MM-DD}';

    protected $description = 'Terbitkan tagihan berulang yang sudah masuk jadwal H-reminderDays secara idempoten';

    public function handle(BillingService $billing): int
    {
        $date = $this->option('date')
            ? CarbonImmutable::parse((string) $this->option('date'), 'Asia/Jakarta')
            : Clock::today();

        $created = $billing->runBilling($date);
        $this->info("Tagihan baru diterbitkan: {$created->count()}");

        return self::SUCCESS;
    }
}

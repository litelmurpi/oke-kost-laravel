<?php

namespace Tests\Unit;

use App\Models\Contract;
use App\Services\ContractSchedule;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ContractScheduleTest extends TestCase
{
    private ContractSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->schedule = new ContractSchedule;
    }

    public function test_bulanan_dari_tanggal_15(): void
    {
        $start = CarbonImmutable::parse('2026-07-15');
        $this->assertSame('2026-07-15', $this->schedule->periodStart($start, 0, 1)->toDateString());
        $this->assertSame('2026-10-15', $this->schedule->periodStart($start, 3, 1)->toDateString());
        $this->assertSame('2026-08-14', $this->schedule->periodEnd($start, 0, 1)->toDateString());
    }

    public function test_masuk_tanggal_31_tidak_bergeser(): void
    {
        $start = CarbonImmutable::parse('2026-01-31');
        $this->assertSame('2026-02-28', $this->schedule->periodStart($start, 1, 1)->toDateString());
        $this->assertSame('2026-03-31', $this->schedule->periodStart($start, 2, 1)->toDateString());
        $this->assertSame('2026-04-30', $this->schedule->periodStart($start, 3, 1)->toDateString());
    }

    public function test_tahun_kabisat_29_feb(): void
    {
        $start = CarbonImmutable::parse('2028-02-29');
        $this->assertSame('2029-02-28', $this->schedule->periodStart($start, 12, 1)->toDateString());
        $this->assertSame('2028-03-29', $this->schedule->periodStart($start, 1, 1)->toDateString());
    }

    public function test_siklus_3_dan_6_bulan(): void
    {
        $this->assertSame('2026-05-09', $this->schedule->periodStart(CarbonImmutable::parse('2026-02-09'), 1, 3)->toDateString());
        $this->assertSame('2026-05-08', $this->schedule->periodEnd(CarbonImmutable::parse('2026-02-09'), 0, 3)->toDateString());
        $this->assertSame('2026-07-06', $this->schedule->periodStart(CarbonImmutable::parse('2026-01-06'), 1, 6)->toDateString());

        $c3 = new Contract(['term_months' => 12, 'cycle_months' => '3']);
        $c6 = new Contract(['term_months' => 12, 'cycle_months' => '6']);
        $this->assertSame(4, $this->schedule->periodCount($c3));
        $this->assertSame(2, $this->schedule->periodCount($c6));
    }

    public function test_akhir_kontrak_inklusif(): void
    {
        $c1 = new Contract(['start_date' => '2026-08-01', 'term_months' => 6, 'cycle_months' => '1']);
        $c2 = new Contract(['start_date' => '2026-07-15', 'term_months' => 6, 'cycle_months' => '1']);
        $this->assertSame('2027-01-31', $this->schedule->contractEnd($c1)->toDateString());
        $this->assertSame('2027-01-14', $this->schedule->contractEnd($c2)->toDateString());
    }

    public function test_tanggal_terbit_h_min_n_tidak_lebih_awal_dari_checkin(): void
    {
        $this->assertSame('2026-10-13', $this->schedule->issueDateFor(CarbonImmutable::parse('2026-10-20'), 7)->toDateString());
        $this->assertSame('2026-10-20', $this->schedule->issueDateFor(CarbonImmutable::parse('2026-11-03'), 14)->toDateString());
        $this->assertSame(
            '2026-10-19',
            $this->schedule->issueDateFor(CarbonImmutable::parse('2026-10-20'), 14, CarbonImmutable::parse('2026-10-19'))->toDateString(),
        );
    }

    public function test_pilihan_durasi_sesuai_siklus(): void
    {
        $this->assertSame([1, 3, 6, 12], $this->schedule->termOptions(1));
        $this->assertSame([3, 6, 12], $this->schedule->termOptions(3));
        $this->assertSame([6, 12], $this->schedule->termOptions(6));
    }

    public function test_fase_kontrak(): void
    {
        $c = new Contract([
            'start_date' => '2026-08-01',
            'term_months' => 6,
            'cycle_months' => '1',
            'status' => 'active',
        ]);
        $this->assertSame('upcoming', $this->schedule->contractPhase($c, CarbonImmutable::parse('2026-07-30')));
        $this->assertSame('running', $this->schedule->contractPhase($c, CarbonImmutable::parse('2026-10-19')));
        $this->assertSame('ending', $this->schedule->contractPhase($c, CarbonImmutable::parse('2027-01-05')));
        $this->assertSame('expired', $this->schedule->contractPhase($c, CarbonImmutable::parse('2027-02-01')));
        $this->assertSame(2, $this->schedule->currentPeriodIndex($c, CarbonImmutable::parse('2026-10-19')));

        $c->status = 'ended';
        $this->assertSame('ended', $this->schedule->contractPhase($c, CarbonImmutable::parse('2026-10-19')));
    }
}

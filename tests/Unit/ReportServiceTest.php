<?php

namespace Tests\Unit;

use App\Models\Property;
use App\Models\Room;
use App\Services\OccupancyService;
use App\Services\PaymentService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReportService $reports;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reports = app(ReportService::class);
    }

    public function test_hunian(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $kp = Property::where('code', 'KP43B')->firstOrFail();

        $occWs = $this->reports->occupancy($ws);
        $this->assertSame(28, $occWs['total']);
        $this->assertSame(22, $occWs['occupied']);
        $this->assertSame(3, $occWs['vacant']);
        $this->assertSame(3, $occWs['maintenance']);
        $this->assertEqualsWithDelta(22 / 28, $occWs['rate'], 0.0001);

        $occKp = $this->reports->occupancy($kp);
        $this->assertSame(7, $occKp['total']);
        $this->assertSame(5, $occKp['occupied']);
    }

    public function test_pendapatan_bulan_berjalan_dan_seri_6_bulan(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $m = $this->reports->monthIncome($ws, '2026-10', $this->seedToday());

        $this->assertSame($m['billed'], $m['collected'] + $m['outstanding']);
        $this->assertSame(4, $m['counts']['pending']);
        $this->assertSame(2, $m['counts']['late']);
        $this->assertSame($m['total'], array_sum($m['counts']));
        $this->assertGreaterThan(0, $m['collected']);

        $series = $this->reports->incomeSeries($ws, $this->seedToday());
        $this->assertSame(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'], collect($series)->pluck('month')->all());
        $this->assertTrue(collect($series)->slice(0, 5)->every(fn ($x) => $x['outstanding'] === 0));
    }

    public function test_deposit_dipisah_dari_pendapatan_buku_kas(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r02 = Room::where('property_id', $ws->id)->where('room_number', '02')->firstOrFail();

        // Check-in di Oktober: tagihan masuk mencakup deposit Rp850.000
        $res = app(OccupancyService::class)->checkIn(
            $r02,
            ['name' => 'Budi Santoso', 'phone' => '08120009999'],
            ['start_date' => '2026-10-20', 'cycle_months' => 1, 'term_months' => 6, 'rent' => 850000, 'deposit' => 850000],
            $this->seedToday(),
        );
        app(PaymentService::class)->recordCashPayment($res['invoice'], $this->seedToday(), null, false, $this->seedToday()->setTime(10, 0));

        $cashBook = $this->reports->cashBook($ws, '2026-10');
        $entry = $cashBook['entries']->firstWhere('invoice.id', $res['invoice']->id);
        $this->assertSame(850000, $entry['deposit_amount']);
        $this->assertSame(850000 + 50000 + 25000, $entry['operating_amount']);
        $this->assertGreaterThanOrEqual(850000, $cashBook['totalDepositIn']);

        // Bulan Agustus punya pengembalian deposit Wahyu Hidayat Rp800.000
        $aug = $this->reports->cashBook($ws, '2026-08');
        $this->assertSame(800000, $aug['totalDepositRefund']);
    }

    public function test_ketepatan_bayar_dan_todo_pemilik(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $rate = $this->reports->onTimeRate($ws, $this->seedToday());
        $this->assertNotNull($rate);
        $this->assertGreaterThan(0.6, $rate);
        $this->assertLessThan(1.0, $rate);

        $todo = $this->reports->ownerTodo($ws, $this->seedToday());
        $this->assertCount(4, $todo['pending']);
        $this->assertCount(2, $todo['late']);
        $this->assertCount(1, $todo['newTickets']);

        $up = $this->reports->upcomingDue($ws, $this->seedToday(), 14);
        $this->assertSame('Dimas Pratama', $up->first()->contract->tenant->name);

        $ending = $this->reports->endingContracts($ws, CarbonImmutable::parse('2026-10-20'), 30);
        $this->assertTrue($ending->every(fn ($x) => $x['end']->toDateString() <= '2026-11-19'));
    }
}

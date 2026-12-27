<?php

namespace Tests\Unit;

use App\Exceptions\DomainException;
use App\Models\Property;
use App\Models\Room;
use App\Services\BillingService;
use App\Services\ContractSchedule;
use App\Services\OccupancyService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LifecycleTest extends TestCase
{
    use RefreshDatabase;

    private OccupancyService $occupancy;

    private ContractSchedule $schedule;

    private BillingService $billing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->occupancy = app(OccupancyService::class);
        $this->schedule = app(ContractSchedule::class);
        $this->billing = app(BillingService::class);
    }

    public function test_checkin_membuat_kontrak_tagihan_awal_dan_kode_8_karakter(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r02 = Room::where('property_id', $ws->id)->where('room_number', '02')->firstOrFail();

        $res = $this->occupancy->checkIn(
            $r02,
            ['name' => 'Sinta Dewi', 'phone' => '081299998888'],
            ['start_date' => '2026-10-19', 'cycle_months' => 1, 'term_months' => 6, 'rent' => 850000, 'deposit' => 850000],
            $this->seedToday(),
        );

        $this->assertSame('occupied', $r02->fresh()->status);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $res['tenant']->activation_code);
        $this->assertSame('2027-04-18', $this->schedule->contractEnd($res['contract'])->toDateString());
        $this->assertSame(0, $res['invoice']->period_index);
        $this->assertSame(
            [
                ['Sewa kamar', 850000],
                ['WiFi', 50000],
                ['Kebersihan', 25000],
                ['Deposit', 850000],
            ],
            $res['invoice']->items->map(fn ($i) => [$i->label, $i->amount])->all(),
        );
    }

    public function test_checkin_tanpa_deposit_di_kos_putra_43b(): void
    {
        $kp = Property::where('code', 'KP43B')->firstOrFail();
        $r07 = Room::where('property_id', $kp->id)->where('room_number', 'K-07')->firstOrFail();

        $res = $this->occupancy->checkIn(
            $r07,
            ['name' => 'Gilang', 'phone' => '08123456789'],
            ['start_date' => '2026-10-20', 'cycle_months' => 3, 'term_months' => 6, 'rent' => 1500000, 'deposit' => 1500000],
            $this->seedToday(),
        );

        $this->assertSame(0, $res['contract']->deposit);
        $this->assertSame([4500000, 15000, 45000], $res['invoice']->items->pluck('amount')->all());
    }

    public function test_perpanjang_kontrak_menambah_durasi_dan_tagihan(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r07 = Room::where('property_id', $ws->id)->where('room_number', '07')->firstOrFail();
        $c = $r07->activeContract;

        $this->assertSame('2027-01-14', $this->schedule->contractEnd($c)->toDateString());
        $c = $this->occupancy->extendContract($c, 6, $this->seedToday());
        $this->assertSame('2027-07-14', $this->schedule->contractEnd($c)->toDateString());

        $this->billing->runBilling(CarbonImmutable::parse('2027-01-10'));
        $this->assertTrue($c->invoices()->whereDate('due_date', '2027-01-15')->exists());
    }

    public function test_checkout_dengan_tunggakan_diblokir_kecuali_potong_deposit(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r15 = Room::where('property_id', $ws->id)->where('room_number', '15')->firstOrFail();
        $c = $r15->activeContract;

        $pv = $this->occupancy->checkoutPreview($c, $this->seedToday(), [], false, $this->seedToday());
        $this->assertTrue($pv['blocked']);

        try {
            $this->occupancy->checkout($c, $this->seedToday(), [], false, null, $this->seedToday());
            $this->fail('Seharusnya diblokir');
        } catch (DomainException $e) {
            $this->assertStringContainsString('belum lunas', $e->getMessage());
        }

        $inv = $pv['outstanding']->first();
        $owed = $this->billing->total($inv, $ws, $this->seedToday());
        $pv2 = $this->occupancy->checkoutPreview($c, $this->seedToday(), [['label' => 'Cat', 'amount' => 100000]], true, $this->seedToday());
        $this->assertSame($c->deposit - 100000 - $owed, $pv2['refund']);

        if ($pv2['refund'] >= 0) {
            $this->occupancy->checkout($c, $this->seedToday(), [['label' => 'Cat', 'amount' => 100000]], true, null, $this->seedToday());
            $this->assertSame('paid', $inv->fresh()->status);
            $this->assertSame('deposit', $inv->fresh()->paid_via);
            $this->assertSame('vacant', $r15->fresh()->status);
        }
    }

    public function test_checkout_bersih_membuat_kamar_kosong_dan_void_tagihan_masa_depan(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r03 = Room::where('property_id', $ws->id)->where('room_number', '03')->firstOrFail();
        $c = $r03->activeContract;

        // Dimas jatuh tempo 20 Okt -> checkout per 19 Okt membatalkan tagihan 20 Okt
        $outDate = CarbonImmutable::parse('2026-10-19');
        $ended = $this->occupancy->checkout($c, $outDate, [], false, null, $outDate);

        $this->assertSame('ended', $ended->status);
        $this->assertSame($c->deposit, $ended->checkout->refund);
        $this->assertSame('void', $c->invoices()->whereDate('due_date', '2026-10-20')->firstOrFail()->status);
        $this->assertSame('vacant', $r03->fresh()->status);
    }

    public function test_potongan_melebihi_deposit_ditolak(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r01 = Room::where('property_id', $ws->id)->where('room_number', '01')->firstOrFail();
        $c = $r01->activeContract;

        $this->expectException(DomainException::class);
        $this->occupancy->checkout($c, $this->seedToday(), [['label' => 'Rusak', 'amount' => $c->deposit + 1]], false, null, $this->seedToday());
    }
}

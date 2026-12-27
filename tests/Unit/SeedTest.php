<?php

namespace Tests\Unit;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_wisma_seturan_22_terisi_3_kosong_3_perbaikan(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $counts = [
            'occupied' => $ws->rooms()->where('status', 'occupied')->count(),
            'vacant' => $ws->rooms()->where('status', 'vacant')->count(),
            'maintenance' => $ws->rooms()->where('status', 'maintenance')->count(),
        ];
        $this->assertSame(['occupied' => 22, 'vacant' => 3, 'maintenance' => 3], $counts);
    }

    public function test_kos_putra_43b_7_kamar_tanpa_denda_dan_deposit(): void
    {
        $kp = Property::where('code', 'KP43B')->firstOrFail();
        $this->assertSame(7, $kp->rooms()->count());
        $this->assertSame(5, $kp->rooms()->where('status', 'occupied')->count());
        $this->assertSame(1, $kp->rooms()->where('status', 'vacant')->count());
        $this->assertSame(1, $kp->rooms()->where('status', 'maintenance')->count());

        $contracts = Contract::whereHas('room', fn ($q) => $q->where('property_id', $kp->id))->get();
        $this->assertTrue($contracts->every(fn (Contract $c) => $c->deposit === 0));

        $billing = app(BillingService::class);
        $kpInv = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $kp->id))->get();
        $this->assertTrue($kpInv->every(fn (Invoice $i) => $billing->lateFee($i, $kp, $this->seedToday()) === 0));

        $r04 = Room::where('property_id', $kp->id)->where('room_number', 'K-04')->firstOrFail();
        $inv04 = $kpInv->firstWhere('contract_id', $r04->activeContract->id);
        $this->assertContains('Listrik alat besar', $inv04->items->pluck('label')->all());
    }

    public function test_4_bukti_menunggu_dan_2_tagihan_terlambat_di_wisma_seturan(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $billing = app(BillingService::class);
        $states = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $ws->id))
            ->where('status', '!=', 'void')
            ->with('payments')
            ->get()
            ->map(fn (Invoice $i) => $billing->invoiceState($i, $this->seedToday()));

        $this->assertSame(4, $states->filter(fn ($s) => $s === 'pending')->count());
        $this->assertSame(2, $states->filter(fn ($s) => $s === 'late')->count());
    }

    public function test_dimas_tagihan_oktober_jatuh_tempo_besok_termasuk_listrik(): void
    {
        $dimas = Tenant::where('name', 'Dimas Pratama')->firstOrFail();
        $inv = Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $dimas->id))
            ->whereDate('due_date', '2026-10-20')
            ->with('items', 'payments')
            ->firstOrFail();

        $billing = app(BillingService::class);
        $this->assertSame('2026-10-13', $inv->issue_date->toDateString());
        $this->assertSame('due', $billing->invoiceState($inv, $this->seedToday()));
        $this->assertTrue($inv->items->contains('kind', 'electricity'));
        $this->assertSame(User::where('email', 'dimas@okekost.id')->firstOrFail()->id, $dimas->user_id);
    }

    public function test_aulia_bukti_kurang_10rb_karena_denda_1_hari(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $aulia = Tenant::where('name', 'Aulia Fitri')->firstOrFail();
        $inv = Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $aulia->id))
            ->whereDate('due_date', '2026-10-15')
            ->with('items', 'payments')
            ->firstOrFail();
        $pay = $inv->payments->firstOrFail();
        $billing = app(BillingService::class);

        $this->assertSame('pending', $pay->status);
        $this->assertSame(10000, $billing->lateFee($inv, $ws, $pay->transfer_date));
        $this->assertSame(10000, $billing->subtotal($inv) + $billing->lateFee($inv, $ws, $pay->transfer_date) - $pay->amount);
    }

    public function test_meter_oktober_12_dari_22_kamar(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $count = MeterReading::where('period', '2026-10')
            ->whereHas('contract.room', fn ($q) => $q->where('property_id', $ws->id))
            ->count();
        $this->assertSame(12, $count);
    }

    public function test_wahyu_kamar_02_sudah_checkout(): void
    {
        $wahyu = Tenant::where('name', 'Wahyu Hidayat')->firstOrFail();
        $this->assertNull($wahyu->activeContract);
        $c = $wahyu->contracts()->with('checkout')->firstOrFail();
        $this->assertSame('ended', $c->status);
        $this->assertSame(800000, $c->checkout->refund);
    }
}

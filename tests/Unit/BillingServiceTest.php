<?php

namespace Tests\Unit;

use App\Exceptions\DomainException;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Room;
use App\Services\BillingService;
use App\Services\MeterService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $billing;

    private PaymentService $payments;

    private MeterService $meter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->billing = app(BillingService::class);
        $this->payments = app(PaymentService::class);
        $this->meter = app(MeterService::class);
    }

    public function test_mesin_tagihan_idempoten(): void
    {
        $before = Invoice::count();
        $this->assertCount(0, $this->billing->runBilling($this->seedToday()));

        $this->billing->runBilling(CarbonImmutable::parse('2026-11-30'));
        $this->billing->runBilling(CarbonImmutable::parse('2026-11-30'));

        $this->assertGreaterThan($before, Invoice::count());
        $pairs = Invoice::all(['contract_id', 'period_index'])->map(fn ($i) => "{$i->contract_id}:{$i->period_index}");
        $this->assertSame($pairs->count(), $pairs->unique()->count());
    }

    public function test_tagihan_terbit_h_14_untuk_kos_putra_43b(): void
    {
        $kp = Property::where('code', 'KP43B')->firstOrFail();
        $r01 = Room::where('property_id', $kp->id)->where('room_number', 'K-01')->firstOrFail();
        $c = $r01->activeContract;

        $this->assertFalse($c->invoices()->whereDate('due_date', '2026-11-03')->exists());
        $this->billing->runBilling(CarbonImmutable::parse('2026-10-19'));
        $this->assertFalse($c->invoices()->whereDate('due_date', '2026-11-03')->exists());

        $created = $this->billing->runBilling(CarbonImmutable::parse('2026-10-20'));
        $inv = $created->firstWhere('contract_id', $c->id);
        $this->assertNotNull($inv);
        $this->assertSame('2026-11-03', $inv->due_date->toDateString());
        $this->assertSame('2026-10-20', $inv->issue_date->toDateString());
        $this->assertSame(
            ['Sewa kamar', 'Iuran Pemuda RT Dero', 'Retribusi Kebersihan & Sampah'],
            $inv->items->pluck('label')->all(),
        );
    }

    public function test_denda_per_hari_tenggang_maksimal_dan_beku_saat_lunas(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $kp = Property::where('code', 'KP43B')->firstOrFail();
        $r15 = Room::where('property_id', $ws->id)->where('room_number', '15')->firstOrFail();
        $inv = $r15->activeContract->invoices()->whereDate('due_date', '2026-10-10')->firstOrFail();

        $this->assertSame(0, $this->billing->lateFee($inv, $ws, CarbonImmutable::parse('2026-10-10')));
        $this->assertSame(90000, $this->billing->lateFee($inv, $ws, CarbonImmutable::parse('2026-10-19')));
        $this->assertSame(300000, $this->billing->lateFee($inv, $ws, CarbonImmutable::parse('2027-03-01')));

        $ws->late_fee_grace_days = 3;
        $this->assertSame(60000, $this->billing->lateFee($inv, $ws, CarbonImmutable::parse('2026-10-19')));
        $ws->late_fee_grace_days = 0;

        $kpInv = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $kp->id))
            ->where('status', 'open')
            ->firstOrFail();
        $this->assertSame(0, $this->billing->lateFee($kpInv, $kp, CarbonImmutable::parse('2027-01-01')));

        $this->payments->recordCashPayment($inv, $this->seedToday(), null, false, $this->seedToday()->setTime(10, 0));
        $inv->refresh();
        $this->assertSame(90000, $inv->late_fee_final);
        $this->assertSame(
            $this->billing->subtotal($inv) + 90000,
            $this->billing->total($inv, $ws, CarbonImmutable::parse('2026-12-31')),
        );
    }

    public function test_hapuskan_denda_dan_undo_persetujuan(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r07 = Room::where('property_id', $ws->id)->where('room_number', '07')->firstOrFail();
        $inv = $r07->activeContract->invoices()->whereDate('due_date', '2026-10-15')->firstOrFail();
        $pay = $inv->payments()->where('status', 'pending')->firstOrFail();

        $now = $this->seedToday()->setTime(10, 0);
        $this->payments->approvePayment($pay, null, true, $now);
        $inv->refresh();
        $this->assertSame('paid', $inv->status);
        $this->assertTrue($inv->late_fee_waived);
        $this->assertSame($this->billing->subtotal($inv), $this->billing->total($inv, $ws, $this->seedToday()));

        $this->payments->undoApproval($pay, true, $now->addSeconds(5));
        $inv->refresh();
        $this->assertSame('open', $inv->status);
        $this->assertSame('pending', $this->billing->invoiceState($inv, $this->seedToday()));
    }

    public function test_undo_ditolak_setelah_lewat_60_detik(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r07 = Room::where('property_id', $ws->id)->where('room_number', '07')->firstOrFail();
        $inv = $r07->activeContract->invoices()->whereDate('due_date', '2026-10-15')->firstOrFail();
        $pay = $inv->payments()->where('status', 'pending')->firstOrFail();

        $now = $this->seedToday()->setTime(10, 0);
        $this->payments->approvePayment($pay, null, false, $now);

        $this->expectException(DomainException::class);
        $this->payments->undoApproval($pay, true, $now->addSeconds(65));
    }

    public function test_tolak_bukti_dan_kirim_ulang(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r10 = Room::where('property_id', $ws->id)->where('room_number', '10')->firstOrFail();
        $inv = $r10->activeContract->invoices()->where('status', 'open')->firstOrFail();
        $pay = $inv->payments()->where('status', 'pending')->firstOrFail();

        try {
            $this->payments->rejectPayment($pay, '   ');
            $this->fail('Seharusnya melempar DomainException');
        } catch (DomainException $e) {
            $this->assertStringContainsString('alasan', $e->getMessage());
        }

        $this->payments->rejectPayment($pay, 'Nominal tidak terbaca');
        $this->assertSame('late', $this->billing->invoiceState($inv->fresh('payments'), $this->seedToday()));

        $this->payments->submitPayment($inv, 950000, $this->seedToday(), null, 'proofs/test.jpg', null, $this->seedToday()->setTime(11, 0));
        $this->assertSame('pending', $this->billing->invoiceState($inv->fresh('payments'), $this->seedToday()));

        $this->expectException(DomainException::class);
        $this->payments->submitPayment($inv, 950000, $this->seedToday(), null, 'proofs/test2.jpg', null, $this->seedToday()->setTime(11, 5));
    }

    public function test_catat_meter_listrik_dan_koreksi_periode_sama(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r15 = Room::where('property_id', $ws->id)->where('room_number', '15')->firstOrFail();
        $prev = MeterReading::where('contract_id', $r15->activeContract->id)->orderByDesc('period')->firstOrFail();

        $res = $this->meter->recordReading($r15, $prev->current_reading + 87, '2026-10', $this->seedToday());
        $this->assertSame($prev->current_reading, $res['reading']->previous_reading);
        $inv = $res['attachedTo'];
        $this->assertNotNull($inv);
        $line = $inv->items->firstWhere('reading_id', $res['reading']->id);
        $this->assertSame(87 * 1444, $line->amount);
        $this->assertSame('87 kWh × Rp1.444', $line->hint);

        $this->meter->recordReading($r15, $prev->current_reading + 90, '2026-10', $this->seedToday());
        $inv->refresh();
        $this->assertCount(1, $inv->items->where('reading_id', $res['reading']->id));
        $this->assertSame(90 * 1444, $inv->items->firstWhere('reading_id', $res['reading']->id)->amount);
    }

    public function test_meter_lebih_kecil_atau_kamar_kosong_ditolak(): void
    {
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r15 = Room::where('property_id', $ws->id)->where('room_number', '15')->firstOrFail();

        try {
            $this->meter->recordReading($r15, 1, '2026-10', $this->seedToday());
            $this->fail('Seharusnya ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString('lebih kecil', $e->getMessage());
        }

        $r02 = Room::where('property_id', $ws->id)->where('room_number', '02')->firstOrFail();
        $this->expectException(DomainException::class);
        $this->meter->recordReading($r02, 9999, '2026-10', $this->seedToday());
    }
}

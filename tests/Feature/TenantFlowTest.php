<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_penghuni_buka_beranda_riwayat_dan_kirim_bukti_bayar(): void
    {
        Storage::fake('local');
        $dimasUser = User::where('email', 'dimas@okekost.id')->firstOrFail();
        $dimas = $dimasUser->tenant;
        $inv = Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $dimas->id))
            ->where('status', 'open')
            ->firstOrFail();

        $this->actingAs($dimasUser)->get('/h')->assertOk()->assertSee('Dimas');
        $this->actingAs($dimasUser)->get('/h/riwayat')->assertOk();
        $this->actingAs($dimasUser)->get('/h/akun')->assertOk();
        $this->actingAs($dimasUser)->get("/h/tagihan/{$inv->id}")->assertOk();
        $this->actingAs($dimasUser)->get("/h/tagihan/{$inv->id}/bayar")->assertOk();

        // Tolak upload file ilegal
        $this->actingAs($dimasUser)->post("/h/tagihan/{$inv->id}/bayar", [
            'proof' => UploadedFile::fake()->create('bad.exe', 50),
            'amount' => 950000,
            'transfer_date' => '2026-10-19',
        ])->assertSessionHasErrors('proof');

        // Upload bukti valid
        $this->actingAs($dimasUser)->post("/h/tagihan/{$inv->id}/bayar", [
            'proof' => UploadedFile::fake()->image('struk.png', 500, 700),
            'amount' => 950000,
            'transfer_date' => '2026-10-19',
            'note' => 'Sudah transfer via m-BCA',
        ])->assertRedirect("/h/tagihan/{$inv->id}");

        $pay = Payment::where('invoice_id', $inv->id)->where('status', 'pending')->firstOrFail();
        Storage::disk('local')->assertExists($pay->proof_path);
        $this->actingAs($dimasUser)->get("/media/proof/{$pay->id}")->assertOk();

        // Penghuni tidak boleh mengakses tagihan penghuni lain (IDOR)
        $otherInv = Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', '!=', $dimas->id))->firstOrFail();
        $this->actingAs($dimasUser)->get("/h/tagihan/{$otherInv->id}")->assertForbidden();
    }

    public function test_penghuni_unduh_kuitansi_lunas_dan_keluhan_dan_ajukan_berhenti(): void
    {
        Storage::fake('local');
        $dimasUser = User::where('email', 'dimas@okekost.id')->firstOrFail();
        $paidInv = Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $dimasUser->tenant->id))
            ->where('status', 'paid')
            ->firstOrFail();

        $pdf = $this->actingAs($dimasUser)->get("/h/tagihan/{$paidInv->id}/kuitansi.pdf");
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        // Kirim keluhan baru
        $this->actingAs($dimasUser)->post('/h/keluhan', [
            'category' => 'internet',
            'title' => 'WiFi lambat sekali',
            'description' => 'Sejak kemarin sore WiFi sangat lambat di kamar.',
            'photos' => [UploadedFile::fake()->image('speedtest.jpg')],
        ])->assertRedirect();

        $ticket = Ticket::where('title', 'WiFi lambat sekali')->firstOrFail();
        $this->actingAs($dimasUser)->get("/h/keluhan/{$ticket->id}")->assertOk();
        $this->actingAs($dimasUser)->get("/media/ticket/{$ticket->id}/0")->assertOk();

        // Ajukan selesai sewa & batalkan
        $this->actingAs($dimasUser)->post('/h/selesai', [
            'planned_date' => '2026-11-19',
            'note' => 'Lulus kuliah',
        ])->assertRedirect();
        $this->assertNotNull(Tenant::find($dimasUser->tenant->id)->activeContract->end_requested_at);

        $this->actingAs($dimasUser)->post('/h/selesai/batal')->assertRedirect();
        $this->assertNull(Tenant::find($dimasUser->tenant->id)->activeContract->end_requested_at);
    }
}

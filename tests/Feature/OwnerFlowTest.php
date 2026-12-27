<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_idor_lintas_pemilik_ditolak_403(): void
    {
        $ratna = User::where('email', 'ratna@okekost.id')->firstOrFail();
        $kp = Property::where('code', 'KP43B')->firstOrFail();
        $kpRoom = $kp->rooms()->firstOrFail();
        $kpInvoice = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $kp->id))->firstOrFail();
        $kpTicket = Ticket::whereHas('contract.room', fn ($q) => $q->where('property_id', $kp->id))->firstOrFail();

        $this->actingAs($ratna)->get("/p/properti/{$kp->id}")->assertForbidden();
        $this->actingAs($ratna)->get("/p/kamar/{$kpRoom->id}")->assertForbidden();
        $this->actingAs($ratna)->get("/p/tagihan/{$kpInvoice->id}")->assertForbidden();
        $this->actingAs($ratna)->get("/p/keluhan/{$kpTicket->id}")->assertForbidden();
    }

    public function test_semua_halaman_pemilik_terbuka(): void
    {
        $ratna = User::where('email', 'ratna@okekost.id')->firstOrFail();

        $this->actingAs($ratna)->get('/p')->assertOk()->assertSee('Wisma Seturan');
        $this->actingAs($ratna)->get('/p/kamar')->assertOk();
        $this->actingAs($ratna)->get('/p/tagihan')->assertOk();
        $this->actingAs($ratna)->get('/p/verifikasi')->assertOk()->assertSee('Aulia');
        $this->actingAs($ratna)->get('/p/meter')->assertOk();
        $this->actingAs($ratna)->get('/p/keluhan')->assertOk();
        $this->actingAs($ratna)->get('/p/lainnya')->assertOk();
        $this->actingAs($ratna)->get('/p/laporan')->assertOk();
        $this->actingAs($ratna)->get('/p/kas')->assertOk();
        $this->actingAs($ratna)->get('/p/langganan')->assertOk();
        $this->actingAs($ratna)->get('/p/properti')->assertOk();
        $this->actingAs($ratna)->get('/p/akun')->assertOk();
    }

    public function test_checkin_upload_ktp_privat_dan_validasi_file(): void
    {
        Storage::fake('local');
        $ratna = User::where('email', 'ratna@okekost.id')->firstOrFail();
        $condro = User::where('email', 'condro@okekost.id')->firstOrFail();
        $ws = Property::where('code', 'WS')->firstOrFail();
        $r02 = Room::where('property_id', $ws->id)->where('room_number', '02')->firstOrFail();

        // Tolak file .exe
        $this->actingAs($ratna)->post("/p/kamar/{$r02->id}/check-in", [
            'name' => 'Rani Kusuma',
            'phone' => '081288887777',
            'ktp_photo' => UploadedFile::fake()->create('virus.exe', 100),
            'start_date' => '2026-10-19',
            'cycle_months' => 1,
            'term_months' => 6,
            'rent' => 850000,
            'deposit' => 850000,
        ])->assertSessionHasErrors('ktp_photo');

        // Tolak file > 2MB
        $this->actingAs($ratna)->post("/p/kamar/{$r02->id}/check-in", [
            'name' => 'Rani Kusuma',
            'phone' => '081288887777',
            'ktp_photo' => UploadedFile::fake()->image('ktp.jpg')->size(2500),
            'start_date' => '2026-10-19',
            'cycle_months' => 1,
            'term_months' => 6,
            'rent' => 850000,
            'deposit' => 850000,
        ])->assertSessionHasErrors('ktp_photo');

        // Upload valid
        $this->actingAs($ratna)->post("/p/kamar/{$r02->id}/check-in", [
            'name' => 'Rani Kusuma',
            'phone' => '081288887777',
            'id_number' => '3301010101010001',
            'ktp_photo' => UploadedFile::fake()->image('ktp.jpg', 600, 400),
            'start_date' => '2026-10-19',
            'cycle_months' => 1,
            'term_months' => 6,
            'rent' => 850000,
            'deposit' => 850000,
        ])->assertRedirect("/p/kamar/{$r02->id}");

        $tenant = Tenant::where('name', 'Rani Kusuma')->firstOrFail();
        $this->assertNotNull($tenant->id_photo_path);
        Storage::disk('local')->assertExists($tenant->id_photo_path);

        // Pemilik berhak lihat KTP, pemilik lain 403
        $this->actingAs($ratna)->get("/media/ktp/{$tenant->id}")->assertOk();
        $this->actingAs($condro)->get("/media/ktp/{$tenant->id}")->assertForbidden();
    }

    public function test_verifikasi_bayar_undo_dan_kuitansi_pdf(): void
    {
        $ratna = User::where('email', 'ratna@okekost.id')->firstOrFail();
        $aulia = Tenant::where('name', 'Aulia Fitri')->firstOrFail();
        $inv = Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $aulia->id))
            ->whereDate('due_date', '2026-10-15')
            ->firstOrFail();
        $pay = $inv->payments()->where('status', 'pending')->firstOrFail();

        // Kuitansi PDF belum tersedia sebelum lunas
        $this->actingAs($ratna)->get("/p/tagihan/{$inv->id}/kuitansi.pdf")->assertNotFound();

        $this->actingAs($ratna)->from("/p/verifikasi?bayar={$pay->id}")->post("/p/verifikasi/{$pay->id}/setuju", [
            'waive_late_fee' => '0',
        ])->assertRedirect("/p/verifikasi?bayar={$pay->id}")
            ->assertSessionHas('error', 'Nominal transfer masih kurang Rp10.000. Periksa kembali bukti bayar.');

        $this->assertSame('open', $inv->fresh()->status);
        $this->assertSame('pending', $pay->fresh()->status);

        $originalAmount = $pay->amount;
        $pay->update(['amount' => $originalAmount - 1000]);

        $this->actingAs($ratna)->postJson("/p/verifikasi/{$pay->id}/setuju", [
            'waive_late_fee' => true,
        ])->assertUnprocessable()->assertJsonPath('message', 'Nominal transfer masih kurang Rp1.000. Periksa kembali bukti bayar.');

        $this->assertSame('open', $inv->fresh()->status);
        $this->assertSame('pending', $pay->fresh()->status);
        $pay->update(['amount' => $originalAmount]);

        // Approve dengan hapuskan denda
        $this->actingAs($ratna)->post("/p/verifikasi/{$pay->id}/setuju", [
            'waive_late_fee' => '1',
        ])->assertRedirect('/p/verifikasi')->assertSessionHas('undo');

        $this->assertSame('paid', $inv->fresh()->status);

        // Unduh kuitansi PDF berhasil
        $pdf = $this->actingAs($ratna)->get("/p/tagihan/{$inv->id}/kuitansi.pdf");
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        // Undo persetujuan masih dalam batas waktu
        $this->actingAs($ratna)->post("/p/verifikasi/{$pay->id}/batal")
            ->assertRedirect("/p/verifikasi?bayar={$pay->id}");
        $this->assertSame('open', $inv->fresh()->status);
        $this->assertSame('pending', $pay->fresh()->status);
    }

    public function test_crud_kamar_dan_meter_listrik_dan_keluhan_pemilik(): void
    {
        $ratna = User::where('email', 'ratna@okekost.id')->firstOrFail();
        $ws = Property::where('code', 'WS')->firstOrFail();

        // Tambah kamar baru -> perbaikan -> selesai -> hapus
        $this->actingAs($ratna)->post('/p/kamar', [
            'room_number' => '99',
            'floor' => 2,
            'rent' => 950000,
            'facilities' => ['Kasur', 'Lemari'],
            'meter_start' => 100,
        ])->assertRedirect();

        $r99 = Room::where('property_id', $ws->id)->where('room_number', '99')->firstOrFail();
        $this->actingAs($ratna)->post("/p/kamar/{$r99->id}/perbaikan", ['note' => 'Pasang gorden'])
            ->assertRedirect();
        $this->assertSame('maintenance', $r99->fresh()->status);

        $this->actingAs($ratna)->post("/p/kamar/{$r99->id}/perbaikan", ['clear' => '1'])
            ->assertRedirect();
        $this->assertSame('vacant', $r99->fresh()->status);

        $this->actingAs($ratna)->delete("/p/kamar/{$r99->id}")->assertRedirect('/p/kamar');
        $this->assertNull(Room::find($r99->id));

        // Catat meter kamar 15
        $r15 = Room::where('property_id', $ws->id)->where('room_number', '15')->firstOrFail();
        $this->actingAs($ratna)->post('/p/meter', [
            'room_id' => $r15->id,
            'current_reading' => 5000,
        ])->assertRedirect();

        // Balas & selesaikan keluhan
        $ticket = Ticket::where('status', 'new')->whereHas('contract.room', fn ($q) => $q->where('property_id', $ws->id))->firstOrFail();
        $this->actingAs($ratna)->post("/p/keluhan/{$ticket->id}", [
            'message' => 'Sudah diganti kran baru.',
            'status' => 'done',
        ])->assertRedirect();
        $this->assertSame('done', $ticket->fresh()->status);
    }
}

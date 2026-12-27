<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/p')->assertRedirect('/masuk');
        $this->get('/h')->assertRedirect('/masuk');
        $this->get('/admin')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertSee('OkeKost');
    }

    public function test_login_dengan_email_dan_nomor_hp_serta_throttle_5_kali(): void
    {
        $this->post('/masuk', ['identifier' => 'ratna@okekost.id', 'password' => 'demo123'])
            ->assertRedirect('/p');
        $this->assertAuthenticated();
        $this->post('/keluar')->assertRedirect('/masuk');

        // Login pakai nomor HP
        $this->post('/masuk', ['identifier' => '081200001001', 'password' => 'demo123'])
            ->assertRedirect('/p');
        $this->post('/keluar');

        // 5 kali gagal lalu kena throttle pada percobaan ke-6
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['identifier' => 'ratna@okekost.id', 'password' => 'salah123'])
                ->assertSessionHasErrors('identifier');
        }
        $res = $this->post('/masuk', ['identifier' => 'ratna@okekost.id', 'password' => 'demo123']);
        $res->assertSessionHasErrors('identifier');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('identifier'));
        $this->assertGuest();
    }

    public function test_pemilik_nonaktif_tidak_bisa_masuk(): void
    {
        $bambang = Owner::where('business_name', 'Griya Condongcatur')->firstOrFail();
        $this->assertFalse($bambang->is_active);

        $this->post('/masuk', ['identifier' => $bambang->user->email, 'password' => 'demo123'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_rbac_memisahkan_rute_pemilik_penghuni_admin(): void
    {
        $owner = User::where('email', 'ratna@okekost.id')->firstOrFail();
        $tenant = User::where('email', 'dimas@okekost.id')->firstOrFail();
        $admin = User::where('email', 'admin@okekost.id')->firstOrFail();

        $this->actingAs($owner)->get('/p')->assertOk();
        $this->actingAs($owner)->get('/h')->assertForbidden();
        $this->actingAs($owner)->get('/admin')->assertForbidden();

        $this->actingAs($tenant)->get('/h')->assertOk();
        $this->actingAs($tenant)->get('/p')->assertForbidden();
        $this->actingAs($tenant)->get('/admin')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/p')->assertForbidden();
        $this->actingAs($admin)->get('/h')->assertForbidden();
    }

    public function test_registrasi_pemilik_mandiri_dan_aktivasi_penghuni_8_karakter(): void
    {
        $this->post('/daftar', [
            'business_name' => 'Kos Melati Baru',
            'name' => 'Siti Aminah',
            'email' => 'siti@melati.id',
            'phone' => '081234567899',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/p/properti/baru');

        $this->assertAuthenticated();
        $this->post('/keluar');

        // Aktivasi penghuni Kos Putra 43B dengan kode 8 karakter (KP43B004 / 081322220004)
        $this->post('/aktivasi', [
            'code' => 'KP43B004',
            'phone' => '081399999999', // nomor salah
            'email' => 'dimash@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHas('error');

        $this->post('/aktivasi', [
            'code' => 'KP43B004',
            'phone' => '081322220004',
            'email' => 'dimash@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/h');

        $this->assertAuthenticated();
    }
}

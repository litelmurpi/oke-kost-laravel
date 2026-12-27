<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_mengelola_pemilik_dan_paket_langganan(): void
    {
        $admin = User::where('email', 'admin@okekost.id')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Ringkasan');
        $this->actingAs($admin)->get('/admin/pemilik')->assertOk()->assertSee('Wisma Seturan');
        $this->actingAs($admin)->get('/admin/paket')->assertOk()->assertSee('Starter');
        $this->actingAs($admin)->get('/admin/akun')->assertOk();

        // Tambah pemilik baru
        $this->actingAs($admin)->post('/admin/pemilik', [
            'business_name' => 'Kos Mawar',
            'name' => 'Budi Hartono',
            'email' => 'budi@mawar.id',
            'phone' => '081234560001',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect();

        $newOwner = Owner::where('business_name', 'Kos Mawar')->firstOrFail();

        // Nonaktifkan lalu aktifkan lagi
        $this->actingAs($admin)->post("/admin/pemilik/{$newOwner->id}/aktif", ['is_active' => '0'])->assertRedirect();
        $this->assertFalse($newOwner->fresh()->is_active);
        $this->actingAs($admin)->post("/admin/pemilik/{$newOwner->id}/aktif", ['is_active' => '1'])->assertRedirect();
        $this->assertTrue($newOwner->fresh()->is_active);

        // Update paket valid & tolak celah
        $starter = SubscriptionPlan::where('name', 'Starter')->firstOrFail();
        $this->actingAs($admin)->put("/admin/paket/{$starter->id}", [
            'min_rooms' => 1,
            'max_rooms' => 10,
            'price_per_occupied_room' => 12000,
        ])->assertRedirect();
        $this->assertSame(12000, $starter->fresh()->price_per_occupied_room);

        $this->actingAs($admin)->from('/admin/paket')->put("/admin/paket/{$starter->id}", [
            'min_rooms' => 1,
            'max_rooms' => 8, // celah ke 11
            'price_per_occupied_room' => 13000,
        ])->assertRedirect('/admin/paket')
            ->assertSessionHas('error')
            ->assertSessionHas('editing_plan', $starter->id)
            ->assertSessionHasInput('max_rooms', 8)
            ->assertSessionHasInput('price_per_occupied_room', 13000);

        $this->assertSame(10, $starter->fresh()->max_rooms);
        $this->assertSame(12000, $starter->fresh()->price_per_occupied_room);

        $this->get('/admin/paket')->assertOk()->assertSee('value="13000"', false);
    }

    public function test_panel_demo_geser_tanggal_dan_ganti_akun(): void
    {
        $this->post('/demo/switch', ['email' => 'ratna@okekost.id'])->assertRedirect('/p');
        $this->assertAuthenticated();

        $this->post('/demo/shift', ['days' => 7])
            ->assertRedirect()
            ->assertSessionHas('demo_today', '2026-10-26');

        // Matikan mode demo -> 404
        config(['okekost.demo' => false]);
        $this->post('/demo/shift', ['days' => 1])->assertNotFound();
    }
}

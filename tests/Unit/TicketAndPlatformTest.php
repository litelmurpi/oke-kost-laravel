<?php

namespace Tests\Unit;

use App\Exceptions\DomainException;
use App\Models\Owner;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\PlatformService;
use App\Services\SubscriptionService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAndPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_siklus_keluhan_dan_pembatasan_transisi(): void
    {
        $tickets = app(TicketService::class);
        $dimas = Tenant::where('name', 'Dimas Pratama')->firstOrFail();

        $t = $tickets->createTicket($dimas, 'air', 'Air keruh', 'Air kamar mandi keruh sejak pagi.');
        $this->assertStringStartsWith('TCK-', $t->code);
        $this->assertSame('new', $t->status);

        $t = $tickets->updateTicket($t, 'owner', 'Sedang dicek pompa', 'in_progress');
        $this->assertSame('in_progress', $t->status);

        $t = $tickets->updateTicket($t, 'owner', 'Filter sudah dikuras', 'done');
        $this->assertSame('done', $t->status);
        $this->assertNotNull($t->closed_at);

        // Penghuni bisa membuka kembali keluhan
        $t = $tickets->updateTicket($t, 'tenant', 'Masih agak keruh', 'in_progress');
        $this->assertSame('in_progress', $t->status);
        $this->assertNull($t->closed_at);

        // Penghuni tidak bisa menutup keluhan sendiri
        $this->expectException(DomainException::class);
        $tickets->updateTicket($t, 'tenant', 'Selesai', 'done');
    }

    public function test_langganan_srs_dan_tagihan_per_kamar_terisi(): void
    {
        $sub = app(SubscriptionService::class);
        $condro = Owner::where('business_name', 'Kos Putra 43B')->firstOrFail();
        $info = $sub->ownerPlan($condro);

        $this->assertSame('Starter', $info['plan']->name);
        $this->assertSame(7, $info['rooms']);
        $this->assertSame(5, $info['occupied']);
        $this->assertSame(5 * 10000, $info['estimate']);

        $ratna = Owner::where('business_name', 'Wisma Seturan')->firstOrFail();
        $rInfo = $sub->ownerPlan($ratna);
        $this->assertSame('Growth', $rInfo['plan']->name);
        $this->assertSame(28, $rInfo['rooms']);
        $this->assertSame(22, $rInfo['occupied']);
        $this->assertSame(22 * 8500, $rInfo['estimate']);
    }

    public function test_update_paket_menolak_rentang_bercelah(): void
    {
        $platform = app(PlatformService::class);
        $starter = SubscriptionPlan::where('name', 'Starter')->firstOrFail();

        $this->expectException(DomainException::class);
        $platform->updatePlan($starter, [
            'min_rooms' => 1,
            'max_rooms' => 9, // celah ke Growth yang mulai dari 11
            'price_per_occupied_room' => 10000,
        ]);
    }
}

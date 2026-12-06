<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'id' => 1,
                'name' => 'Starter',
                'min_rooms' => 1,
                'max_rooms' => 10,
                'price_per_occupied_room' => 10000,
                'features' => ['Tagihan otomatis H-14', 'Verifikasi bukti bayar', 'Keluhan penghuni'],
            ],
            [
                'id' => 2,
                'name' => 'Growth',
                'min_rooms' => 11,
                'max_rooms' => 30,
                'price_per_occupied_room' => 8500,
                'features' => ['Semua fitur Starter', 'Catat meter listrik', 'Laporan hunian & buku kas'],
            ],
            [
                'id' => 3,
                'name' => 'Pro',
                'min_rooms' => 31,
                'max_rooms' => 100,
                'price_per_occupied_room' => 7000,
                'features' => ['Semua fitur Growth', 'Banyak properti', 'Laporan lengkap & prioritas'],
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['id' => $plan['id']], $plan);
        }
    }
}

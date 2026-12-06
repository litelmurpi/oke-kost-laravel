<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@okekost.id'],
            [
                'role' => 'admin',
                'name' => 'Admin OkeKost',
                'phone' => '081200000000',
                'password_hash' => Hash::make('demo123'),
                'created_at' => '2025-12-01 09:00:00',
            ]
        );
    }
}

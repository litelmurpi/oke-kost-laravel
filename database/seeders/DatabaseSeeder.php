<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            AdminSeeder::class,
            Kos43BSeeder::class,
        ]);

        if (config('okekost.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}

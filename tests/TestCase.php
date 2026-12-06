<?php

namespace Tests;

use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected bool $seed = true;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    protected function seedOkeKost(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    protected function seedToday(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) config('okekost.seed_today', '2026-10-20'), 'Asia/Jakarta');
    }
}

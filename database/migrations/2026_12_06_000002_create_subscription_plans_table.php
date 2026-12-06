<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('name', 30)->unique();
            $table->unsignedSmallInteger('min_rooms');
            $table->unsignedSmallInteger('max_rooms');
            $table->decimal('price_per_occupied_room', 10, 2)->nullable();
            $table->json('features')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};

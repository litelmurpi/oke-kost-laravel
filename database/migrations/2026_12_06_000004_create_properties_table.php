<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('code', 10);
            $table->string('name', 100);
            $table->string('address', 255);
            $table->string('bank_name', 30);
            $table->string('bank_account_number', 30);
            $table->string('bank_account_holder', 100);
            $table->boolean('late_fee_enabled')->default(false);
            $table->decimal('late_fee_per_day', 10, 2)->default(0);
            $table->unsignedTinyInteger('late_fee_grace_days')->default(3);
            $table->unsignedTinyInteger('late_fee_max_days')->default(30);
            $table->boolean('deposit_enabled')->default(false);
            $table->unsignedTinyInteger('deposit_months')->default(0);
            $table->unsignedTinyInteger('reminder_days')->default(14);
            $table->boolean('electricity_metered')->default(false);
            $table->decimal('electricity_rate_per_kwh', 10, 2)->default(1500);
            $table->date('created_at');

            $table->unique(['owner_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};

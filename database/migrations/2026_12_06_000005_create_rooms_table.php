<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('room_number', 10);
            $table->tinyInteger('floor')->default(1);
            $table->string('size', 20)->nullable();
            $table->decimal('rent', 12, 2);
            $table->json('facilities')->nullable();
            $table->enum('status', ['vacant', 'occupied', 'maintenance'])->default('vacant')->index();
            $table->string('maintenance_note', 255)->nullable();
            $table->date('maintenance_since')->nullable();
            $table->decimal('meter_start', 10, 2)->default(0);

            $table->unique(['property_id', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};

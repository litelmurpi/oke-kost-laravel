<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('start_date');
            $table->unsignedSmallInteger('term_months');
            $table->enum('cycle_months', ['1', '3', '6'])->default('1');
            $table->decimal('rent', 12, 2);
            $table->decimal('deposit', 12, 2)->default(0);
            $table->enum('status', ['active', 'ended'])->default('active')->index();
            $table->dateTime('end_requested_at')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->string('end_note', 255)->nullable();
            $table->boolean('end_request_seen')->default(false);
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};

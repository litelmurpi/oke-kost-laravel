<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->unsignedTinyInteger('plan_id')->nullable();
            $table->foreign('plan_id')->references('id')->on('subscription_plans')->nullOnDelete()->cascadeOnUpdate();
            $table->string('business_name', 100);
            $table->enum('billing_status', ['trial', 'paid', 'overdue'])->default('trial');
            $table->date('trial_ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('joined_at');
            $table->json('snapshot')->nullable();
            $table->unsignedInteger('ticket_seq')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owners');
    }
};

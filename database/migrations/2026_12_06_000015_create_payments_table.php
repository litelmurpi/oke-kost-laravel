<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->decimal('amount', 12, 2);
            $table->date('transfer_date');
            $table->enum('method', ['transfer', 'cash'])->default('transfer');
            $table->string('proof_path', 255)->nullable();
            $table->json('proof_meta')->nullable();
            $table->string('note', 255)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->dateTime('submitted_at')->useCurrent();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('reject_reason', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

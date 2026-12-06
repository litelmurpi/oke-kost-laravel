<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('reading_id')->nullable()->constrained('meter_readings')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('kind', ['rent', 'fee', 'electricity', 'deposit']);
            $table->string('label', 100);
            $table->string('hint', 100)->nullable();
            $table->decimal('amount', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};

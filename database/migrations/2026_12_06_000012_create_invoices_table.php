<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete()->cascadeOnUpdate();
            $table->unsignedSmallInteger('period_index');
            $table->date('period_start');
            $table->date('period_end');
            $table->date('issue_date');
            $table->date('due_date')->index();
            $table->enum('status', ['open', 'paid', 'void'])->default('open')->index();
            $table->date('paid_at')->nullable();
            $table->enum('paid_via', ['transfer', 'cash', 'deposit'])->nullable();
            $table->decimal('late_fee_final', 12, 2)->nullable()->default(0);
            $table->boolean('late_fee_waived')->default(false);

            $table->unique(['contract_id', 'period_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};

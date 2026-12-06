<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('category', ['air', 'listrik', 'internet', 'kebersihan', 'fasilitas', 'lainnya']);
            $table->string('title', 100);
            $table->string('description', 500);
            $table->json('photos')->nullable();
            $table->enum('status', ['new', 'in_progress', 'done'])->default('new')->index();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('closed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};

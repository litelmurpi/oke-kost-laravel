<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email', 100)->nullable();
            $table->char('id_number', 16)->nullable();
            $table->string('id_photo_path', 255)->nullable();
            $table->string('emergency_contact', 100)->nullable();
            $table->char('activation_code', 8)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};

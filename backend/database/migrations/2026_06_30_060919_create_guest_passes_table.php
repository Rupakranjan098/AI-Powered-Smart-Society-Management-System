<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            $table->string('guest_name');
            $table->string('guest_mobile');
            $table->string('vehicle_number')->nullable();
            $table->date('valid_date');
            $table->string('qr_code_token')->unique();
            $table->string('status')->default('pending'); // pending, used, expired
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_passes');
    }
};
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

            // Satu pesanan hanya memiliki satu pembayaran (D-006).
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('metode_bayar', 20);
            $table->string('status_bayar', 20)->default('menunggu');
            $table->timestamp('waktu_bayar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

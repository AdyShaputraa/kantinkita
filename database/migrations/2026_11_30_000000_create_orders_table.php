<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pesanan', 30)->unique();

            // user_id NULL untuk walk-in; nama pemesan disimpan sebagai snapshot.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('kasir_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('nama_pemesan', 100);
            $table->string('tipe_pesanan', 10)->default('online');
            $table->decimal('total_harga', 12, 2)->unsigned()->default(0);
            $table->string('status_pesanan', 25)->default('menunggu_konfirmasi');
            $table->text('catatan_pesanan')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status_pesanan', 'created_at']);
            $table->index('created_at');
            $table->index('kasir_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

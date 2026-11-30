<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // Aktor audit tidak boleh hilang saat user dihapus.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->string('status_lama', 25)->nullable();
            $table->string('status_baru', 25);

            // Append-only: hanya created_at, tanpa updated_at (BR-045).
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};

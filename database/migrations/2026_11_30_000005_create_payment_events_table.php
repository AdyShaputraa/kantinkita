<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();

            // Sumber event: webhook, challenge status, kasir, atau expiry sistem.
            $table->string('source', 30);
            $table->string('event', 50);
            $table->string('transaction_status', 30)->nullable();
            $table->string('status_code', 10)->nullable();
            $table->string('gross_amount', 20)->nullable();
            $table->boolean('signature_valid')->nullable();
            $table->json('payload')->nullable();

            // Append-only, sama seperti order_status_logs.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};

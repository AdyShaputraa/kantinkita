<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('midtrans_order_id', 50)->nullable()->unique()->after('waktu_bayar');
            $table->string('midtrans_transaction_id', 50)->nullable()->index()->after('midtrans_order_id');
            $table->string('midtrans_payment_type', 30)->nullable()->after('midtrans_transaction_id');
            $table->string('midtrans_transaction_status', 30)->nullable()->after('midtrans_payment_type');
            $table->string('midtrans_fraud_status', 20)->nullable()->after('midtrans_transaction_status');
            $table->string('midtrans_status_code', 10)->nullable()->after('midtrans_fraud_status');
            $table->string('snap_token', 100)->nullable()->after('midtrans_status_code');
            $table->string('snap_redirect_url', 255)->nullable()->after('snap_token');
            $table->timestamp('snap_expires_at')->nullable()->after('snap_redirect_url');

            $table->index(['metode_bayar', 'status_bayar']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['metode_bayar', 'status_bayar']);
            $table->dropUnique(['midtrans_order_id']);
            $table->dropIndex(['midtrans_transaction_id']);
            $table->dropColumn([
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_payment_type',
                'midtrans_transaction_status',
                'midtrans_fraud_status',
                'midtrans_status_code',
                'snap_token',
                'snap_redirect_url',
                'snap_expires_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_status_logs', function (Blueprint $table) {
            // Aktor sistem (webhook Midtrans) tidak terikat ke akun pengguna.
            $table->foreignId('user_id')->nullable()->change();
            $table->string('actor_type', 20)->default('user')->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->dropColumn('actor_type');
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};

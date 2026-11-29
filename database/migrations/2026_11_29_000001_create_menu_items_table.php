<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('nama_menu', 100);
            $table->string('kategori', 30);
            $table->decimal('harga', 10, 2)->unsigned();
            $table->unsignedInteger('stok')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'kategori']);
            $table->index('nama_menu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};

<?php

namespace Database\Seeders;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    /**
     * Data menu contoh untuk demo katalog, antrean, dan laporan.
     * Nilai stok dan harga adalah data demo, bukan data penjualan nyata.
     */
    public function run(): void
    {
        $menus = [
            ['nama_menu' => 'Nasi Goreng Ayam', 'kategori' => MenuCategory::MakananUtama, 'harga' => 18000, 'stok' => 25, 'aktif' => true],
            ['nama_menu' => 'Mie Ayam Bakso', 'kategori' => MenuCategory::MakananUtama, 'harga' => 15000, 'stok' => 18, 'aktif' => true],
            ['nama_menu' => 'Ayam Geprek + Nasi', 'kategori' => MenuCategory::MakananUtama, 'harga' => 17000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Nasi Campur', 'kategori' => MenuCategory::MakananUtama, 'harga' => 16000, 'stok' => 30, 'aktif' => true],
            ['nama_menu' => 'Sate Ayam', 'kategori' => MenuCategory::MakananUtama, 'harga' => 20000, 'stok' => 12, 'aktif' => true],
            ['nama_menu' => 'Tahu Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 8000, 'stok' => 40, 'aktif' => true],
            ['nama_menu' => 'Pisang Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 10000, 'stok' => 22, 'aktif' => true],
            ['nama_menu' => 'Kentang Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 12000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Tempe Mendoan', 'kategori' => MenuCategory::Camilan, 'harga' => 8000, 'stok' => 15, 'aktif' => true],
            ['nama_menu' => 'Es Teh Manis', 'kategori' => MenuCategory::Minuman, 'harga' => 5000, 'stok' => 50, 'aktif' => true],
            ['nama_menu' => 'Es Jeruk', 'kategori' => MenuCategory::Minuman, 'harga' => 7000, 'stok' => 6, 'aktif' => true],
            ['nama_menu' => 'Kopi Hitam', 'kategori' => MenuCategory::Minuman, 'harga' => 6000, 'stok' => 20, 'aktif' => false],
        ];

        foreach ($menus as $menu) {
            MenuItem::updateOrCreate(
                ['nama_menu' => $menu['nama_menu']],
                [
                    'kategori' => $menu['kategori'],
                    'harga' => $menu['harga'],
                    'stok' => $menu['stok'],
                    'aktif' => $menu['aktif'],
                ],
            );
        }
    }
}

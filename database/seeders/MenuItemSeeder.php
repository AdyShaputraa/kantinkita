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
            // Makanan utama
            ['nama_menu' => 'Nasi Goreng Ayam', 'kategori' => MenuCategory::MakananUtama, 'harga' => 18000, 'stok' => 25, 'aktif' => true],
            ['nama_menu' => 'Nasi Goreng Kampung', 'kategori' => MenuCategory::MakananUtama, 'harga' => 16000, 'stok' => 20, 'aktif' => true],
            ['nama_menu' => 'Nasi Goreng Seafood', 'kategori' => MenuCategory::MakananUtama, 'harga' => 22000, 'stok' => 14, 'aktif' => true],
            ['nama_menu' => 'Mie Ayam Bakso', 'kategori' => MenuCategory::MakananUtama, 'harga' => 15000, 'stok' => 18, 'aktif' => true],
            ['nama_menu' => 'Mie Ayam Original', 'kategori' => MenuCategory::MakananUtama, 'harga' => 13000, 'stok' => 24, 'aktif' => true],
            ['nama_menu' => 'Mie Goreng Jawa', 'kategori' => MenuCategory::MakananUtama, 'harga' => 14000, 'stok' => 16, 'aktif' => true],
            ['nama_menu' => 'Ayam Geprek + Nasi', 'kategori' => MenuCategory::MakananUtama, 'harga' => 17000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Ayam Penyet + Nasi', 'kategori' => MenuCategory::MakananUtama, 'harga' => 18000, 'stok' => 11, 'aktif' => true],
            ['nama_menu' => 'Nasi Campur', 'kategori' => MenuCategory::MakananUtama, 'harga' => 16000, 'stok' => 30, 'aktif' => true],
            ['nama_menu' => 'Nasi Uduk Ayam', 'kategori' => MenuCategory::MakananUtama, 'harga' => 17000, 'stok' => 9, 'aktif' => true],
            ['nama_menu' => 'Sate Ayam', 'kategori' => MenuCategory::MakananUtama, 'harga' => 20000, 'stok' => 12, 'aktif' => true],
            ['nama_menu' => 'Sate Kambing', 'kategori' => MenuCategory::MakananUtama, 'harga' => 25000, 'stok' => 7, 'aktif' => true],
            ['nama_menu' => 'Bakso Sapi', 'kategori' => MenuCategory::MakananUtama, 'harga' => 15000, 'stok' => 21, 'aktif' => true],
            ['nama_menu' => 'Bakso Urat', 'kategori' => MenuCategory::MakananUtama, 'harga' => 16000, 'stok' => 13, 'aktif' => true],
            ['nama_menu' => 'Soto Ayam', 'kategori' => MenuCategory::MakananUtama, 'harga' => 14000, 'stok' => 19, 'aktif' => true],
            ['nama_menu' => 'Soto Betawi', 'kategori' => MenuCategory::MakananUtama, 'harga' => 17000, 'stok' => 8, 'aktif' => true],
            ['nama_menu' => 'Nasi Rames', 'kategori' => MenuCategory::MakananUtama, 'harga' => 15000, 'stok' => 26, 'aktif' => true],
            ['nama_menu' => 'Pecel Lele', 'kategori' => MenuCategory::MakananUtama, 'harga' => 16000, 'stok' => 10, 'aktif' => true],
            ['nama_menu' => 'Ikan Bakar', 'kategori' => MenuCategory::MakananUtama, 'harga' => 24000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Nasi Kebuli', 'kategori' => MenuCategory::MakananUtama, 'harga' => 21000, 'stok' => 5, 'aktif' => false],

            // Camilan
            ['nama_menu' => 'Tahu Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 8000, 'stok' => 40, 'aktif' => true],
            ['nama_menu' => 'Tahu Crispy', 'kategori' => MenuCategory::Camilan, 'harga' => 9000, 'stok' => 35, 'aktif' => true],
            ['nama_menu' => 'Tempe Mendoan', 'kategori' => MenuCategory::Camilan, 'harga' => 8000, 'stok' => 15, 'aktif' => true],
            ['nama_menu' => 'Tempe Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 7000, 'stok' => 28, 'aktif' => true],
            ['nama_menu' => 'Pisang Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 10000, 'stok' => 22, 'aktif' => true],
            ['nama_menu' => 'Pisang Cokelat', 'kategori' => MenuCategory::Camilan, 'harga' => 12000, 'stok' => 17, 'aktif' => true],
            ['nama_menu' => 'Kentang Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 12000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Singkong Goreng', 'kategori' => MenuCategory::Camilan, 'harga' => 9000, 'stok' => 20, 'aktif' => true],
            ['nama_menu' => 'Bakwan Sayur', 'kategori' => MenuCategory::Camilan, 'harga' => 7000, 'stok' => 32, 'aktif' => true],
            ['nama_menu' => 'Cireng', 'kategori' => MenuCategory::Camilan, 'harga' => 8000, 'stok' => 25, 'aktif' => true],
            ['nama_menu' => 'Cilok', 'kategori' => MenuCategory::Camilan, 'harga' => 8000, 'stok' => 18, 'aktif' => true],
            ['nama_menu' => 'Martabak Mini', 'kategori' => MenuCategory::Camilan, 'harga' => 12000, 'stok' => 12, 'aktif' => true],
            ['nama_menu' => 'Roti Bakar', 'kategori' => MenuCategory::Camilan, 'harga' => 11000, 'stok' => 10, 'aktif' => false],
            ['nama_menu' => 'Donat Gula', 'kategori' => MenuCategory::Camilan, 'harga' => 9000, 'stok' => 23, 'aktif' => true],
            ['nama_menu' => 'Lumpia Sayur', 'kategori' => MenuCategory::Camilan, 'harga' => 10000, 'stok' => 14, 'aktif' => true],

            // Minuman
            ['nama_menu' => 'Es Teh Manis', 'kategori' => MenuCategory::Minuman, 'harga' => 5000, 'stok' => 50, 'aktif' => true],
            ['nama_menu' => 'Teh Hangat', 'kategori' => MenuCategory::Minuman, 'harga' => 4000, 'stok' => 40, 'aktif' => true],
            ['nama_menu' => 'Es Jeruk', 'kategori' => MenuCategory::Minuman, 'harga' => 7000, 'stok' => 6, 'aktif' => true],
            ['nama_menu' => 'Jeruk Hangat', 'kategori' => MenuCategory::Minuman, 'harga' => 6000, 'stok' => 30, 'aktif' => true],
            ['nama_menu' => 'Es Jeruk Nipis', 'kategori' => MenuCategory::Minuman, 'harga' => 7000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Kopi Hitam', 'kategori' => MenuCategory::Minuman, 'harga' => 6000, 'stok' => 20, 'aktif' => false],
            ['nama_menu' => 'Kopi Susu', 'kategori' => MenuCategory::Minuman, 'harga' => 9000, 'stok' => 16, 'aktif' => true],
            ['nama_menu' => 'Es Campur', 'kategori' => MenuCategory::Minuman, 'harga' => 12000, 'stok' => 8, 'aktif' => true],
            ['nama_menu' => 'Es Kelapa Muda', 'kategori' => MenuCategory::Minuman, 'harga' => 10000, 'stok' => 0, 'aktif' => true],
            ['nama_menu' => 'Es Cincau', 'kategori' => MenuCategory::Minuman, 'harga' => 8000, 'stok' => 12, 'aktif' => true],
            ['nama_menu' => 'Air Mineral', 'kategori' => MenuCategory::Minuman, 'harga' => 4000, 'stok' => 60, 'aktif' => true],
            ['nama_menu' => 'Susu Cokelat', 'kategori' => MenuCategory::Minuman, 'harga' => 10000, 'stok' => 15, 'aktif' => true],
            ['nama_menu' => 'Susu Putih', 'kategori' => MenuCategory::Minuman, 'harga' => 9000, 'stok' => 18, 'aktif' => true],
            ['nama_menu' => 'Jus Alpukat', 'kategori' => MenuCategory::Minuman, 'harga' => 14000, 'stok' => 9, 'aktif' => false],
            ['nama_menu' => 'Jus Mangga', 'kategori' => MenuCategory::Minuman, 'harga' => 13000, 'stok' => 0, 'aktif' => true],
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

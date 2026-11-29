<?php

namespace App\Support;

final class Navigation
{
    /**
     * Daftar menu sidebar berdasarkan role.
     *
     * @return array<int, array{label: string, path: string, icon: string, active: string}>
     */
    public static function for(?string $role): array
    {
        return match ($role) {
            'pemesan' => [
                ['label' => __('Katalog Menu'), 'path' => '/katalog', 'icon' => 'heroicon-o-book-open', 'active' => 'katalog*'],
                ['label' => __('Pesanan Saya'), 'path' => '/pesanan-saya', 'icon' => 'heroicon-o-clipboard-document-list', 'active' => 'pesanan-saya*'],
            ],
            'kasir' => [
                ['label' => __('Dashboard'), 'path' => '/kasir/dashboard', 'icon' => 'heroicon-o-home', 'active' => 'kasir/dashboard*'],
                ['label' => __('Menu & Stok'), 'path' => '/kasir/menus', 'icon' => 'heroicon-o-squares-2x2', 'active' => 'kasir/menus*'],
                ['label' => __('Antrean Pesanan'), 'path' => '/kasir/orders', 'icon' => 'heroicon-o-queue-list', 'active' => 'kasir/orders*'],
                ['label' => __('Laporan Penjualan'), 'path' => '/kasir/reports', 'icon' => 'heroicon-o-chart-bar', 'active' => 'kasir/reports*'],
            ],
            'dapur' => [
                ['label' => __('Antrean Dapur'), 'path' => '/dapur/queue', 'icon' => 'heroicon-o-fire', 'active' => 'dapur/*'],
            ],
            'admin' => [
                ['label' => __('Dashboard Admin'), 'path' => '/admin/dashboard', 'icon' => 'heroicon-o-shield-check', 'active' => 'admin/dashboard*'],
                ['label' => __('Kelola Akun'), 'path' => '/admin/users', 'icon' => 'heroicon-o-users', 'active' => 'admin/users*'],
            ],
            default => [],
        };
    }

    public static function label(?string $role): string
    {
        return match ($role) {
            'pemesan' => __('Pemesan'),
            'kasir' => __('Kasir'),
            'dapur' => __('Dapur'),
            'admin' => __('Admin'),
            default => __('Tamu'),
        };
    }
}

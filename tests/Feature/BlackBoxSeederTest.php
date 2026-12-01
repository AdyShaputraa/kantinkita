<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Services\ReportService;
use Database\Seeders\BlackBoxSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlackBoxSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_black_box_seeder_is_deterministic_and_idempotent(): void
    {
        $this->seed(BlackBoxSeeder::class);
        $this->seed(BlackBoxSeeder::class);

        $this->assertDatabaseCount('orders', 6);
        $this->assertDatabaseCount('payments', 6);
        $this->assertDatabaseCount('order_items', 7);
        $this->assertDatabaseCount('order_status_logs', 16);

        $this->assertSame(12, MenuItem::query()->where('nama_menu', 'Nasi Goreng Ayam')->sole()->stok);
        $this->assertSame(1, MenuItem::query()->where('nama_menu', 'Mie Ayam Original')->sole()->stok);
        $this->assertSame(20, MenuItem::query()->where('nama_menu', 'Es Teh Manis')->sole()->stok);

        $this->assertSame(1, Order::query()->where('kode_pesanan', 'KNT-20261125-015')->sole()->items()->count());
        $this->assertSame('36000.00', Order::query()->where('kode_pesanan', 'KNT-20261125-015')->sole()->total_harga);
    }

    public function test_black_box_seeder_report_totals_match_manual_calculation(): void
    {
        $this->seed(BlackBoxSeeder::class);

        $report = app(ReportService::class)->salesReport('2026-11-25', '2026-11-25');

        $this->assertSame(2, $report['total_transactions']);
        $this->assertEqualsWithDelta(80000, (float) $report['total_revenue'], 0.01);
        $this->assertSame(
            [
                ['Mie Ayam Original', 3, '39000.00'],
                ['Nasi Goreng Ayam', 2, '36000.00'],
                ['Es Teh Manis', 1, '5000.00'],
            ],
            array_map(
                static fn (array $row): array => [$row['nama_menu'], $row['total_qty'], $row['total_subtotal']],
                $report['best_sellers'],
            ),
        );
    }
}

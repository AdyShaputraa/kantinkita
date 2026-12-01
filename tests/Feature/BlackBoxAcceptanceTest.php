<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\BlackBoxSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Skenario black box Tabel 21 (issue #42).
 *
 * Setiap test diberi kode BB agar hasilnya dapat langsung dipetakan ke
 * dokumen pengujian dan laporan UTS.
 */
class BlackBoxAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bb_01_order_with_sufficient_stock_is_created_and_stock_decreases(): void
    {
        $pemesan = User::factory()->pemesan()->create(['nama_lengkap' => 'Siti Aminah']);
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 12,
        ]);

        $response = $this->actingAs($pemesan)->post('/pesanan', $this->payload([
            ['menu_id' => $menu->id, 'jumlah' => 2],
        ], ['catatan_pesanan' => 'Tanpa sambal']));

        $order = Order::query()->sole();

        $response
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertMatchesRegularExpression('/^KNT-\d{8}-\d{3,4}$/', $order->kode_pesanan);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->status_pesanan);
        $this->assertSame('30000.00', $order->total_harga);
        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertSame(1, $order->statusLogs()->count());
        $this->assertSame(10, $menu->fresh()->stok);

        $this->actingAs($pemesan)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Menunggu Konfirmasi');
    }

    public function test_bb_02_order_over_stock_is_rejected_without_changing_data(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create(['nama_menu' => 'Mie Ayam', 'stok' => 1]);

        $this->actingAs($pemesan)
            ->from('/katalog')
            ->followingRedirects()
            ->post('/pesanan', $this->payload([
                ['menu_id' => $menu->id, 'jumlah' => 2],
            ]))
            ->assertOk()
            ->assertSee('tidak mencukupi')
            ->assertSee('sisa 1');

        $this->assertSame(1, $menu->fresh()->stok);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('order_status_logs', 0);
    }

    public function test_bb_03_payment_verification_and_status_flow_are_logged(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['harga' => 12000, 'stok' => 10]);

        $this->actingAs($pemesan)->post('/pesanan', $this->payload([
            ['menu_id' => $menu->id, 'jumlah' => 2],
        ]))->assertRedirect();

        $order = Order::query()->sole();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
        $this->assertNotNull($order->payment()->sole()->waktu_bayar);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.process', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');
        $this->assertSame(OrderStatus::Diproses, $order->fresh()->status_pesanan);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.ready', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');
        $this->assertSame(OrderStatus::SiapDiambil, $order->fresh()->status_pesanan);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.complete', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Selesai, $order->status_pesanan);
        $this->assertSame(4, $order->statusLogs()->count());

        $logs = $order->statusLogs()->orderBy('id')->get();

        $this->assertNull($logs[0]->status_lama);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $logs[0]->status_baru);
        $this->assertSame(OrderStatus::Diproses, $logs[1]->status_baru);
        $this->assertSame(OrderStatus::SiapDiambil, $logs[2]->status_baru);
        $this->assertSame(OrderStatus::Selesai, $logs[3]->status_baru);

        foreach ($logs->slice(1) as $log) {
            $this->assertSame($kasir->id, $log->user_id);
        }
    }

    public function test_bb_04_cancellation_restores_stock_and_second_cancellation_is_rejected(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['harga' => 5000, 'stok' => 5]);

        $this->actingAs($pemesan)->post('/pesanan', $this->payload([
            ['menu_id' => $menu->id, 'jumlah' => 2],
        ]))->assertRedirect();

        $order = Order::query()->sole();

        $this->assertSame(3, $menu->fresh()->stok);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Dibatalkan, $order->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(5, $menu->fresh()->stok);
        $this->assertSame(2, $order->statusLogs()->count());

        $this->actingAs($kasir)
            ->from(route('kasir.orders.index'))
            ->post(route('kasir.orders.cancel', $order))
            ->assertForbidden();

        $this->assertSame(5, $menu->fresh()->stok);
        $this->assertSame(2, $order->statusLogs()->count());
    }

    public function test_bb_05_report_shows_manual_total_and_excludes_non_qualifying_orders(): void
    {
        $this->seed(BlackBoxSeeder::class);

        $kasir = User::query()->where('username', 'kasir')->firstOrFail();

        $response = $this->actingAs($kasir)->get(
            '/kasir/reports?tanggal_mulai=2026-11-25&tanggal_akhir=2026-11-25',
        );

        $response
            ->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Rp80.000')
            ->assertSee('Mie Ayam Original')
            ->assertDontSee('Kopi Hitam')
            ->assertDontSee('Teh Hangat');

        $report = $response->viewData('report');

        $this->assertSame(2, $report['total_transactions']);
        $this->assertEqualsWithDelta(80000, (float) $report['total_revenue'], 0.01);
        $this->assertCount(3, $report['best_sellers']);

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

    public function test_bb_06_customer_and_kitchen_cannot_access_cashier_pages(): void
    {
        $this->get('/kasir/reports')->assertRedirect('/login');

        foreach ([
            User::factory()->pemesan()->create(),
            User::factory()->dapur()->create(),
        ] as $user) {
            foreach (['/kasir/dashboard', '/kasir/orders', '/kasir/reports'] as $path) {
                $this->actingAs($user)->get($path)->assertForbidden();
            }
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get('/kasir/reports')
            ->assertOk();
    }

    /**
     * @param  list<array{menu_id: int, jumlah: int}>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $items, array $overrides = []): array
    {
        return array_merge([
            'items' => $items,
            'metode_bayar' => PaymentMethod::Tunai->value,
            'catatan_pesanan' => null,
        ], $overrides);
    }
}

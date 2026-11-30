<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Membuktikan laporan penjualan hanya menghitung transaksi yang memenuhi
 * definisi bisnis: pesanan berstatus Selesai dengan pembayaran Lunas (BR-043, BR-044).
 *
 * Dataset lengkap per AC issue #40:
 * - selesai + lunas        → ✅ dihitung
 * - selesai + menunggu     → ❌ tidak dihitung
 * - diproses + lunas       → ❌ tidak dihitung
 * - batal + lunas          → ❌ tidak dihitung
 * - batal + dibatalkan     → ❌ tidak dihitung
 *
 * @see https://github.com/AdyShaputraa/kantinkita/issues/40
 */
class ReportAccuracyTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    // -------------------------------------------------------------------------
    // AC 1 & 2: Hanya selesai+lunas yang masuk; semua skenario non-qualifying
    // -------------------------------------------------------------------------

    public function test_only_completed_and_paid_orders_count_as_transactions(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $menu = $this->makeMenu('Ayam Geprek', 15000);

        // ✅ Qualifying
        $this->makeOrder($menu, 2, OrderStatus::Selesai, PaymentStatus::Lunas);     // 30000

        // ❌ selesai tetapi belum lunas
        $this->makeOrder($menu, 5, OrderStatus::Selesai, PaymentStatus::Menunggu);

        // ❌ diproses + lunas (belum selesai)
        $this->makeOrder($menu, 3, OrderStatus::Diproses, PaymentStatus::Lunas);

        // ❌ siap diambil + lunas
        $this->makeOrder($menu, 4, OrderStatus::SiapDiambil, PaymentStatus::Lunas);

        // ❌ dibatalkan + lunas (edge case: pembayaran masuk tapi pesanan batal)
        $this->makeOrder($menu, 6, OrderStatus::Dibatalkan, PaymentStatus::Lunas);

        // ❌ dibatalkan + dibatalkan (kasus normal batal)
        $this->makeOrder($menu, 7, OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan);

        $report = app(ReportService::class)->salesReport();

        $this->assertSame(1, $report['total_transactions'],
            'Hanya 1 transaksi qualifying (selesai+lunas). Lima lainnya harus diabaikan.');

        $this->assertEqualsWithDelta(30000, (float) $report['total_revenue'], 0.01,
            'Pendapatan = 2 × 15000 = 30000. Pesanan lain tidak boleh dihitung.');

        $this->assertCount(1, $report['best_sellers'],
            'Hanya 1 menu yang muncul di rincian (hanya dari transaksi qualifying).');

        $this->assertSame(2, $report['best_sellers'][0]['total_qty'],
            'Qty harus 2 porsi (hanya dari order qualifying).');
    }

    public function test_cancelled_order_does_not_appear_in_revenue(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $menu = $this->makeMenu('Nasi Campur', 16000);

        // Dibatalkan — tidak boleh ikut sama sekali
        $this->makeOrder($menu, 10, OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan);

        $report = app(ReportService::class)->salesReport();

        $this->assertSame(0, $report['total_transactions'],
            'Pesanan batal tidak boleh masuk hitungan transaksi.');

        $this->assertEqualsWithDelta(0, (float) $report['total_revenue'], 0.01,
            'Pesanan batal tidak boleh masuk hitungan pendapatan.');

        $this->assertSame([], $report['best_sellers'],
            'Pesanan batal tidak boleh muncul di rincian menu.');
    }

    public function test_cancelled_order_with_paid_payment_does_not_appear_in_revenue(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $menu = $this->makeMenu('Es Teh Manis', 5000);

        // Edge case: pembayaran sempat diproses tapi pesanan dibatalkan
        $this->makeOrder($menu, 10, OrderStatus::Dibatalkan, PaymentStatus::Lunas);

        $report = app(ReportService::class)->salesReport();

        $this->assertSame(0, $report['total_transactions'],
            'Pesanan batal+lunas (pembayaran masuk sebelum batal) tidak boleh masuk laporan.');

        $this->assertEqualsWithDelta(0, (float) $report['total_revenue'], 0.01);
        $this->assertSame([], $report['best_sellers']);
    }

    public function test_in_progress_order_does_not_appear_in_revenue(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $menu = $this->makeMenu('Mie Goreng', 13000);

        // Pesanan sedang diproses — belum selesai
        $this->makeOrder($menu, 3, OrderStatus::Diproses, PaymentStatus::Lunas);

        $report = app(ReportService::class)->salesReport();

        $this->assertSame(0, $report['total_transactions'],
            'Pesanan yang belum selesai tidak masuk laporan.');

        $this->assertEqualsWithDelta(0, (float) $report['total_revenue'], 0.01);
        $this->assertSame([], $report['best_sellers']);
    }

    // -------------------------------------------------------------------------
    // AC 3: Total dan qty per menu cocok dengan perhitungan manual
    // -------------------------------------------------------------------------

    public function test_revenue_total_and_per_menu_qty_match_manual_calculation(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $bakso = $this->makeMenu('Bakso Sapi', 15000);
        $tahu = $this->makeMenu('Tahu Crispy', 9000);
        $esTeh = $this->makeMenu('Es Teh Manis', 5000);

        // Transaksi 1: 3 Bakso (45000) + 2 Tahu (18000) = 63000 ✅ selesai+lunas
        $this->makeOrderMulti([
            [$bakso, 3],
            [$tahu, 2],
        ], OrderStatus::Selesai, PaymentStatus::Lunas);

        // Transaksi 2: 1 Bakso (15000) + 4 Es Teh (20000) = 35000 ✅ selesai+lunas
        $this->makeOrderMulti([
            [$bakso, 1],
            [$esTeh, 4],
        ], OrderStatus::Selesai, PaymentStatus::Lunas);

        // Transaksi 3: 5 Es Teh (25000) ✅ selesai+lunas
        $this->makeOrderMulti([
            [$esTeh, 5],
        ], OrderStatus::Selesai, PaymentStatus::Lunas);

        // Noise — tidak masuk
        $this->makeOrder($bakso, 100, OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan);
        $this->makeOrder($tahu, 50, OrderStatus::Diproses, PaymentStatus::Lunas);
        $this->makeOrder($esTeh, 20, OrderStatus::Selesai, PaymentStatus::Menunggu);

        // ---- Perhitungan manual ----
        // Total transaksi qualifying: 3
        // Total pendapatan: 63000 + 35000 + 25000 = 123000
        // Per menu (urut qty menurun):
        //   Es Teh Manis: 4+5 = 9 porsi → subtotal = 9×5000 = 45000
        //   Bakso Sapi  : 3+1 = 4 porsi → subtotal = 4×15000 = 60000
        //   Tahu Crispy : 2   = 2 porsi → subtotal = 2×9000  = 18000

        $report = app(ReportService::class)->salesReport();

        $this->assertSame(3, $report['total_transactions']);
        $this->assertEqualsWithDelta(123000, (float) $report['total_revenue'], 0.01);
        $this->assertCount(3, $report['best_sellers']);

        // Urutan: Es Teh (9) > Bakso (4) > Tahu (2)
        $this->assertSame('Es Teh Manis', $report['best_sellers'][0]['nama_menu']);
        $this->assertSame(9, $report['best_sellers'][0]['total_qty']);
        $this->assertEqualsWithDelta(45000, (float) $report['best_sellers'][0]['total_subtotal'], 0.01);

        $this->assertSame('Bakso Sapi', $report['best_sellers'][1]['nama_menu']);
        $this->assertSame(4, $report['best_sellers'][1]['total_qty']);
        $this->assertEqualsWithDelta(60000, (float) $report['best_sellers'][1]['total_subtotal'], 0.01);

        $this->assertSame('Tahu Crispy', $report['best_sellers'][2]['nama_menu']);
        $this->assertSame(2, $report['best_sellers'][2]['total_qty']);
        $this->assertEqualsWithDelta(18000, (float) $report['best_sellers'][2]['total_subtotal'], 0.01);
    }

    // -------------------------------------------------------------------------
    // AC 4: Test harus gagal bila filter status dihapus
    // (membuktikan test benar-benar menguji logika, bukan sekadar lolos)
    // -------------------------------------------------------------------------

    public function test_report_would_be_wrong_without_status_filter(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $menu = $this->makeMenu('Soto Betawi', 17000);

        // 1 qualifying: selesai + lunas (17000)
        $this->makeOrder($menu, 1, OrderStatus::Selesai, PaymentStatus::Lunas);

        // 4 non-qualifying
        $this->makeOrder($menu, 1, OrderStatus::Selesai, PaymentStatus::Menunggu);
        $this->makeOrder($menu, 1, OrderStatus::Diproses, PaymentStatus::Lunas);
        $this->makeOrder($menu, 1, OrderStatus::Dibatalkan, PaymentStatus::Lunas);
        $this->makeOrder($menu, 1, OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan);

        // Laporan dengan filter yang benar: hanya 1 transaksi
        $filtered = app(ReportService::class)->salesReport();
        $this->assertSame(1, $filtered['total_transactions'],
            'Dengan filter, hanya 1 pesanan qualifying yang dihitung.');

        // Tanpa filter (semua pesanan): jumlah berbeda — ini membuktikan filter bekerja
        $allOrders = Order::query()->count();
        $this->assertGreaterThan(
            $filtered['total_transactions'],
            $allOrders,
            'Total semua pesanan harus lebih banyak dari yang dihitung laporan. '
            .'Jika sama, filter status tidak bekerja dengan benar.'
        );

        // Tanpa filter, revenue juga pasti lebih besar dari yang dilaporkan
        $revenueWithoutFilter = (float) Order::query()->sum('total_harga');
        $this->assertGreaterThan(
            (float) $filtered['total_revenue'],
            $revenueWithoutFilter,
            'Jika filter dihapus, revenue akan lebih besar — membuktikan non-qualifying ikut terhitung.'
        );
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    private function makeMenu(string $name, int $price): MenuItem
    {
        return MenuItem::factory()->create([
            'nama_menu' => $name,
            'harga' => $price,
        ]);
    }

    private function makeOrder(
        MenuItem $menu,
        int $qty,
        OrderStatus $status,
        PaymentStatus $paymentStatus,
        ?Carbon $createdAt = null,
    ): Order {
        return $this->makeOrderMulti([[$menu, $qty]], $status, $paymentStatus, $createdAt);
    }

    /**
     * @param  list<array{0: MenuItem, 1: int}>  $items
     */
    private function makeOrderMulti(
        array $items,
        OrderStatus $status,
        PaymentStatus $paymentStatus,
        ?Carbon $createdAt = null,
    ): Order {
        $total = 0.0;

        foreach ($items as [$menu, $qty]) {
            $total += (float) $menu->harga * $qty;
        }

        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-TEST-%04d', ++$this->sequence),
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Pemesan Akurasi',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => $total,
            'status_pesanan' => $status,
            'catatan_pesanan' => null,
        ]);

        foreach ($items as [$menu, $qty]) {
            $harga = (float) $menu->harga;
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $menu->id,
                'jumlah' => $qty,
                'harga_satuan' => $harga,
                'subtotal' => $harga * $qty,
            ]);
        }

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas ? now() : null,
        ]);

        if ($createdAt instanceof Carbon) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order;
    }
}

<?php

namespace Tests\Feature;

use App\Enums\MenuCategory;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_sales_report_counts_only_completed_and_paid_orders(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));

        $nasiGoreng = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng Spesial',
            'kategori' => MenuCategory::MakananUtama,
            'harga' => 18000,
        ]);
        $esTeh = MenuItem::factory()->create([
            'nama_menu' => 'Es Teh Manis',
            'kategori' => MenuCategory::Minuman,
            'harga' => 5000,
        ]);

        // Qualifying: Selesai + Lunas (Rp41.000)
        $this->createOrderWithItems(
            items: [
                ['menu' => $nasiGoreng, 'jumlah' => 2],
                ['menu' => $esTeh, 'jumlah' => 1],
            ],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
        );

        // Qualifying: Selesai + Lunas (Rp10.000)
        $this->createOrderWithItems(
            items: [
                ['menu' => $esTeh, 'jumlah' => 2],
            ],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
        );

        // Excluded: Selesai tetapi belum lunas
        $this->createOrderWithItems(
            items: [['menu' => $nasiGoreng, 'jumlah' => 3]],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Menunggu,
        );

        // Excluded: Lunas tetapi masih diproses
        $this->createOrderWithItems(
            items: [['menu' => $nasiGoreng, 'jumlah' => 4]],
            status: OrderStatus::Diproses,
            paymentStatus: PaymentStatus::Lunas,
        );

        // Excluded: Lunas tetapi siap diambil (belum selesai)
        $this->createOrderWithItems(
            items: [['menu' => $nasiGoreng, 'jumlah' => 1]],
            status: OrderStatus::SiapDiambil,
            paymentStatus: PaymentStatus::Lunas,
        );

        // Excluded: Dibatalkan
        $this->createOrderWithItems(
            items: [['menu' => $nasiGoreng, 'jumlah' => 5]],
            status: OrderStatus::Dibatalkan,
            paymentStatus: PaymentStatus::Dibatalkan,
        );

        $response = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/reports')
            ->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee(rupiah('51000.00'));

        $report = $response->viewData('report');

        $this->assertSame(2, $report['total_transactions']);
        $this->assertEqualsWithDelta(51000, (float) $report['total_revenue'], 0.01);
        $this->assertCount(2, $report['best_sellers']);

        // Es Teh Manis: 1 + 2 = 3 porsi (Rp15.000), Nasi Goreng Spesial: 2 porsi (Rp36.000)
        $this->assertSame('Es Teh Manis', $report['best_sellers'][0]['nama_menu']);
        $this->assertSame(3, $report['best_sellers'][0]['total_qty']);
        $this->assertEqualsWithDelta(15000, (float) $report['best_sellers'][0]['total_subtotal'], 0.01);

        $this->assertSame('Nasi Goreng Spesial', $report['best_sellers'][1]['nama_menu']);
        $this->assertSame(2, $report['best_sellers'][1]['total_qty']);
        $this->assertEqualsWithDelta(36000, (float) $report['best_sellers'][1]['total_subtotal'], 0.01);

        $response->assertSeeInOrder([
            'Es Teh Manis',
            '3 porsi',
            rupiah('15000.00'),
            'Nasi Goreng Spesial',
            '2 porsi',
            rupiah('36000.00'),
        ]);
    }

    public function test_sales_report_filters_by_date_range_using_jakarta_day_boundaries(): void
    {
        config(['app.display_timezone' => 'Asia/Jakarta']);
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));

        $menuInside = MenuItem::factory()->create(['nama_menu' => 'Soto Ayam', 'harga' => 14000]);
        $menuOutside = MenuItem::factory()->create(['nama_menu' => 'Sate Kambing', 'harga' => 25000]);

        // 2026-11-29 17:30:00 UTC = 2026-11-30 00:30:00 WIB (masuk 30 Nov)
        $this->createOrderWithItems(
            items: [['menu' => $menuInside, 'jumlah' => 2]],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
            createdAt: Carbon::parse('2026-11-29 17:30:00', 'UTC'),
        );

        // 2026-11-29 16:30:00 UTC = 2026-11-29 23:30:00 WIB (di luar 30 Nov)
        $this->createOrderWithItems(
            items: [['menu' => $menuOutside, 'jumlah' => 1]],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
            createdAt: Carbon::parse('2026-11-29 16:30:00', 'UTC'),
        );

        $response = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/reports?tanggal_mulai=2026-11-30&tanggal_akhir=2026-11-30')
            ->assertOk()
            ->assertSee('Soto Ayam')
            ->assertDontSee('Sate Kambing');

        $report = $response->viewData('report');

        $this->assertSame(1, $report['total_transactions']);
        $this->assertEqualsWithDelta(28000, (float) $report['total_revenue'], 0.01);

        // Rentang dua hari mencakup keduanya
        $twoDayReport = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/reports?tanggal_mulai=2026-11-29&tanggal_akhir=2026-11-30')
            ->assertOk()
            ->assertSee('Soto Ayam')
            ->assertSee('Sate Kambing')
            ->viewData('report');

        $this->assertSame(2, $twoDayReport['total_transactions']);
        $this->assertEqualsWithDelta(53000, (float) $twoDayReport['total_revenue'], 0.01);
    }

    public function test_sales_report_matches_manual_calculation_across_seeded_orders(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 14:00:00', 'Asia/Jakarta'));

        $bakso = MenuItem::factory()->create(['nama_menu' => 'Bakso Sapi', 'harga' => 15000]);
        $tahu = MenuItem::factory()->create(['nama_menu' => 'Tahu Crispy', 'harga' => 9000]);
        $jeruk = MenuItem::factory()->create(['nama_menu' => 'Es Jeruk', 'harga' => 7000]);

        $this->createOrderWithItems(
            items: [
                ['menu' => $bakso, 'jumlah' => 3], // 45000
                ['menu' => $tahu, 'jumlah' => 2],  // 18000
            ],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
            createdAt: Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'),
        );

        $this->createOrderWithItems(
            items: [
                ['menu' => $bakso, 'jumlah' => 1], // 15000
                ['menu' => $jeruk, 'jumlah' => 5], // 35000
            ],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
            createdAt: Carbon::parse('2026-11-29 13:00:00', 'Asia/Jakarta'),
        );

        $this->createOrderWithItems(
            items: [
                ['menu' => $tahu, 'jumlah' => 4],  // 36000
                ['menu' => $jeruk, 'jumlah' => 1], // 7000
            ],
            status: OrderStatus::Selesai,
            paymentStatus: PaymentStatus::Lunas,
            createdAt: Carbon::parse('2026-11-30 09:00:00', 'Asia/Jakarta'),
        );

        // Pesanan batal di rentang tanggal yang sama tidak masuk hitungan
        $this->createOrderWithItems(
            items: [['menu' => $bakso, 'jumlah' => 10]],
            status: OrderStatus::Dibatalkan,
            paymentStatus: PaymentStatus::Dibatalkan,
            createdAt: Carbon::parse('2026-11-29 15:00:00', 'Asia/Jakarta'),
        );

        // Manual check:
        // Transaksi selesai & lunas = 3
        // Total pendapatan = (45000+18000) + (15000+35000) + (36000+7000) = 63000 + 50000 + 43000 = 156000
        // Rincian menu urut menurun qty:
        // 1. Tahu Crispy: 2 + 4 = 6 porsi, subtotal = 54000
        // 2. Es Jeruk: 5 + 1 = 6 porsi, subtotal = 42000 (tie-break subtotal lebih tinggi -> Tahu Crispy dulu)
        // 3. Bakso Sapi: 3 + 1 = 4 porsi, subtotal = 60000
        $report = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/reports?tanggal_mulai=2026-11-28&tanggal_akhir=2026-11-30')
            ->assertOk()
            ->viewData('report');

        $this->assertSame(3, $report['total_transactions']);
        $this->assertEqualsWithDelta(156000, (float) $report['total_revenue'], 0.01);
        $this->assertSame([
            ['nama_menu' => 'Tahu Crispy', 'total_qty' => 6, 'subtotal' => 54000.0],
            ['nama_menu' => 'Es Jeruk', 'total_qty' => 6, 'subtotal' => 42000.0],
            ['nama_menu' => 'Bakso Sapi', 'total_qty' => 4, 'subtotal' => 60000.0],
        ], array_map(fn (array $row): array => [
            'nama_menu' => $row['nama_menu'],
            'total_qty' => $row['total_qty'],
            'subtotal' => (float) $row['total_subtotal'],
        ], $report['best_sellers']));
    }

    public function test_sales_report_shows_empty_state_when_no_qualifying_orders_exist(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $menu = MenuItem::factory()->create(['harga' => 12000]);
        $this->createOrderWithItems(
            items: [['menu' => $menu, 'jumlah' => 2]],
            status: OrderStatus::Dibatalkan,
            paymentStatus: PaymentStatus::Dibatalkan,
        );

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/reports?tanggal_mulai=2026-11-01&tanggal_akhir=2026-11-05')
            ->assertOk()
            ->assertSee('Belum ada transaksi pada periode ini')
            ->assertSee('Tidak ada pesanan selesai dan lunas pada rentang tanggal yang dipilih.')
            ->assertSee(route('kasir.reports.index'), false);
    }

    public function test_end_date_before_start_date_shows_validation_error(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/reports')
            ->get('/kasir/reports?tanggal_mulai=2026-11-30&tanggal_akhir=2026-11-29')
            ->assertRedirect('/kasir/reports')
            ->assertSessionHasErrors([
                'tanggal_akhir' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.',
            ]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/reports')
            ->followingRedirects()
            ->get('/kasir/reports?tanggal_mulai=2026-11-30&tanggal_akhir=2026-11-29')
            ->assertOk()
            ->assertSee('Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.');
    }

    public function test_sales_report_query_count_does_not_have_n_plus_one(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));

        $menus = MenuItem::factory()->count(10)->create(['harga' => 10000]);

        foreach ($menus as $menu) {
            $this->createOrderWithItems(
                items: [['menu' => $menu, 'jumlah' => 1]],
                status: OrderStatus::Selesai,
                paymentStatus: PaymentStatus::Lunas,
            );
        }

        $kasir = User::factory()->kasir()->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($kasir)
            ->get('/kasir/reports')
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(6, $queryCount);
    }

    public function test_sales_report_labels_follow_english_locale(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->withSession(['locale' => 'en'])
            ->get('/kasir/reports')
            ->assertOk()
            ->assertSee('Sales Report')
            ->assertSee('Completed Transactions')
            ->assertSee('Revenue (Completed & Paid)')
            ->assertSee('Sales Breakdown by Menu')
            ->assertSee('No transactions in this period');
    }

    /**
     * @param  list<array{menu: MenuItem, jumlah: int}>  $items
     */
    private function createOrderWithItems(
        array $items,
        OrderStatus $status,
        PaymentStatus $paymentStatus,
        ?Carbon $createdAt = null,
    ): Order {
        $total = 0.0;

        foreach ($items as $item) {
            $total += (float) $item['menu']->harga * $item['jumlah'];
        }

        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Pemesan Uji',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => $total,
            'status_pesanan' => $status,
            'catatan_pesanan' => null,
        ]);

        foreach ($items as $item) {
            $harga = (float) $item['menu']->harga;
            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $item['menu']->id,
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $harga,
                'subtotal' => $harga * $item['jumlah'],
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

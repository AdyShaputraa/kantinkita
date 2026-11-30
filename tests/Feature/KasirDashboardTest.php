<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KasirDashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_dashboard_summarizes_only_today_active_orders(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $this->createOrder();
        $this->createOrder(
            ['status_pesanan' => OrderStatus::Diproses],
            ['status_bayar' => PaymentStatus::Lunas],
        );
        $this->createOrder(
            ['status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Lunas],
        );
        $this->createOrder(
            ['status_pesanan' => OrderStatus::Dibatalkan],
            ['status_bayar' => PaymentStatus::Dibatalkan],
        );
        $this->createOrder(
            createdAt: Carbon::parse('2026-11-29 10:00:00', 'Asia/Jakarta'),
        );

        $summary = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Pesanan Aktif Hari Ini')
            ->assertSee('Pendapatan (Selesai & Lunas)')
            ->viewData('summary');

        $this->assertSame(2, $summary['active_orders']);
    }

    public function test_dashboard_revenue_only_counts_completed_and_paid_orders(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $this->createOrder(
            ['total_harga' => 30000, 'status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Lunas],
        );
        $this->createOrder(
            ['total_harga' => 50000, 'status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Menunggu],
        );
        $this->createOrder(
            ['total_harga' => 20000, 'status_pesanan' => OrderStatus::Diproses],
            ['status_bayar' => PaymentStatus::Lunas],
        );
        $this->createOrder(
            ['total_harga' => 40000, 'status_pesanan' => OrderStatus::Dibatalkan],
            ['status_bayar' => PaymentStatus::Dibatalkan],
        );
        $this->createOrder(
            ['total_harga' => 60000, 'status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Lunas],
            Carbon::parse('2026-11-29 10:00:00', 'Asia/Jakarta'),
        );

        $summary = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee(rupiah('30000.00'))
            ->viewData('summary');

        $this->assertEqualsWithDelta(30000, (float) $summary['revenue'], 0.01);
    }

    public function test_dashboard_uses_jakarta_day_boundaries(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $this->createOrder(
            ['total_harga' => 10000, 'status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Lunas],
            Carbon::parse('2026-11-29 17:30:00', 'UTC'),
        );
        $this->createOrder(
            ['total_harga' => 20000, 'status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Lunas],
            Carbon::parse('2026-11-29 16:30:00', 'UTC'),
        );

        $summary = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->viewData('summary');

        $this->assertEqualsWithDelta(10000, (float) $summary['revenue'], 0.01);
    }

    public function test_dashboard_queue_shows_ten_oldest_active_orders(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        $orders = collect(range(1, 11))
            ->map(fn (int $index): Order => $this->createOrder([
                'kode_pesanan' => sprintf('KNT-20261130-%03d', $index),
                'nama_pemesan' => 'Pemesan '.$index,
            ]));

        $completed = $this->createOrder(
            ['kode_pesanan' => 'KNT-SELESAI', 'status_pesanan' => OrderStatus::Selesai],
            ['status_bayar' => PaymentStatus::Lunas],
        );
        $cancelled = $this->createOrder(
            ['kode_pesanan' => 'KNT-BATAL', 'status_pesanan' => OrderStatus::Dibatalkan],
            ['status_bayar' => PaymentStatus::Dibatalkan],
        );
        $yesterday = $this->createOrder(
            ['kode_pesanan' => 'KNT-KEMARIN'],
            createdAt: Carbon::parse('2026-11-29 10:00:00', 'Asia/Jakarta'),
        );

        $response = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee($orders[0]->kode_pesanan)
            ->assertSee($orders[9]->kode_pesanan)
            ->assertDontSee($orders[10]->kode_pesanan)
            ->assertDontSee($completed->kode_pesanan)
            ->assertDontSee($cancelled->kode_pesanan)
            ->assertDontSee($yesterday->kode_pesanan)
            ->assertSee(route('kasir.orders.index'), false);

        $this->assertCount(10, $response->viewData('orders'));

        $html = $response->getContent();

        $this->assertLessThan(
            strpos($html, $orders[1]->kode_pesanan),
            strpos($html, $orders[0]->kode_pesanan),
            'Antrean dashboard harus memakai urutan FIFO.',
        );
    }

    public function test_dashboard_queue_offers_quick_actions_by_status(): void
    {
        $pending = $this->createOrder();
        $paid = $this->createOrder(
            ['status_pesanan' => OrderStatus::Diproses],
            ['status_bayar' => PaymentStatus::Lunas],
        );
        $ready = $this->createOrder(
            ['status_pesanan' => OrderStatus::SiapDiambil],
            ['status_bayar' => PaymentStatus::Lunas],
        );

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee(route('kasir.payments.verify', $pending), false)
            ->assertSee(route('kasir.orders.cancel', $pending), false)
            ->assertSee(route('kasir.orders.ready', $paid), false)
            ->assertSee(route('kasir.orders.complete', $ready), false);
    }

    public function test_quick_stock_widget_lists_six_active_menus_with_lowest_stock(): void
    {
        $lowest = MenuItem::factory()->create([
            'nama_menu' => 'Menu Stok Satu',
            'stok' => 1,
            'aktif' => true,
        ]);
        MenuItem::factory()->create(['nama_menu' => 'Menu Stok Dua', 'stok' => 2, 'aktif' => true]);
        MenuItem::factory()->create(['nama_menu' => 'Menu Stok Tiga', 'stok' => 3, 'aktif' => true]);
        MenuItem::factory()->create(['nama_menu' => 'Menu Stok Empat', 'stok' => 4, 'aktif' => true]);
        MenuItem::factory()->create(['nama_menu' => 'Menu Stok Lima', 'stok' => 5, 'aktif' => true]);
        MenuItem::factory()->create(['nama_menu' => 'Menu Stok Enam', 'stok' => 6, 'aktif' => true]);
        $highest = MenuItem::factory()->create(['nama_menu' => 'Menu Stok Tujuh', 'stok' => 7, 'aktif' => true]);
        $inactive = MenuItem::factory()->create(['nama_menu' => 'Menu Nonaktif', 'stok' => 0, 'aktif' => false]);

        $response = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Stok Cepat')
            ->assertSee($lowest->nama_menu)
            ->assertSee(route('kasir.menus.stock', $lowest), false)
            ->assertDontSee($highest->nama_menu)
            ->assertDontSee($inactive->nama_menu);

        $this->assertCount(6, $response->viewData('menus'));
    }

    public function test_quick_stock_widget_saves_changes_from_dashboard(): void
    {
        $menu = MenuItem::factory()->create(['nama_menu' => 'Es Jeruk', 'stok' => 4]);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->from(route('kasir.dashboard'))
            ->patch(route('kasir.menus.stock', $menu), ['stok' => 0])
            ->assertRedirect(route('kasir.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(0, $menu->refresh()->stok);
        $this->assertSame('Habis', $menu->status_ketersediaan);
    }

    public function test_quick_stock_validation_error_is_shown_on_dashboard(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 4]);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->from(route('kasir.dashboard'))
            ->patch(route('kasir.menus.stock', $menu), ['stok' => -1])
            ->assertRedirect(route('kasir.dashboard'))
            ->assertSessionHasErrors('stok');

        $this->actingAs($kasir)
            ->from(route('kasir.dashboard'))
            ->followingRedirects()
            ->patch(route('kasir.menus.stock', $menu), ['stok' => -1])
            ->assertOk()
            ->assertSee('Stok tidak boleh negatif.');

        $this->assertSame(4, $menu->refresh()->stok);
    }

    public function test_dashboard_shows_empty_states_without_orders_and_menus(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Belum ada pesanan aktif hari ini')
            ->assertSee('Belum ada menu aktif');
    }

    public function test_guest_is_redirected_and_non_cashier_roles_are_forbidden(): void
    {
        $this->get('/kasir/dashboard')->assertRedirect('/login');

        foreach ([User::factory()->pemesan()->create(), User::factory()->dapur()->create()] as $user) {
            $this->actingAs($user)
                ->get('/kasir/dashboard')
                ->assertForbidden();
        }
    }

    public function test_dashboard_labels_follow_english_locale(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->withSession(['locale' => 'en'])
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Active Orders Today')
            ->assertSee('Revenue (Completed & Paid)')
            ->assertSee('Quick Stock');
    }

    /**
     * @param  array<string, mixed>  $orderOverrides
     * @param  array<string, mixed>  $paymentOverrides
     */
    private function createOrder(
        array $orderOverrides = [],
        array $paymentOverrides = [],
        ?Carbon $createdAt = null,
    ): Order {
        $order = Order::create(array_merge([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 12000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
            'catatan_pesanan' => null,
        ], $orderOverrides));

        $order->payment()->create(array_merge([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
        ], $paymentOverrides));

        if ($createdAt !== null) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order;
    }
}

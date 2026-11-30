<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    private int $orderSequence = 0;

    public function test_order_status_enum_labels_and_helpers(): void
    {
        $this->app->setLocale('id');

        $this->assertSame('Menunggu Konfirmasi', OrderStatus::MenungguKonfirmasi->label());
        $this->assertSame('Diproses', OrderStatus::Diproses->label());
        $this->assertSame('Siap Diambil', OrderStatus::SiapDiambil->label());
        $this->assertSame('Selesai', OrderStatus::Selesai->label());
        $this->assertSame('Dibatalkan', OrderStatus::Dibatalkan->label());

        $this->assertTrue(OrderStatus::MenungguKonfirmasi->isActive());
        $this->assertTrue(OrderStatus::Diproses->isActive());
        $this->assertFalse(OrderStatus::Selesai->isActive());
        $this->assertFalse(OrderStatus::Dibatalkan->isActive());
        $this->assertTrue(OrderStatus::Selesai->isTerminal());
        $this->assertTrue(OrderStatus::Dibatalkan->isTerminal());

        $this->assertTrue(OrderStatus::MenungguKonfirmasi->canTransitionTo(OrderStatus::Diproses));
        $this->assertTrue(OrderStatus::MenungguKonfirmasi->canTransitionTo(OrderStatus::Dibatalkan));
        $this->assertTrue(OrderStatus::Diproses->canTransitionTo(OrderStatus::SiapDiambil));
        $this->assertTrue(OrderStatus::SiapDiambil->canTransitionTo(OrderStatus::Selesai));
        $this->assertFalse(OrderStatus::Diproses->canTransitionTo(OrderStatus::Selesai));
        $this->assertFalse(OrderStatus::Selesai->canTransitionTo(OrderStatus::Dibatalkan));
        $this->assertFalse(OrderStatus::Dibatalkan->canTransitionTo(OrderStatus::Diproses));
    }

    public function test_other_enums_have_indonesian_labels(): void
    {
        $this->app->setLocale('id');

        $this->assertSame('Menunggu', PaymentStatus::Menunggu->label());
        $this->assertSame('Lunas', PaymentStatus::Lunas->label());
        $this->assertSame('Dibatalkan', PaymentStatus::Dibatalkan->label());
        $this->assertTrue(PaymentStatus::Lunas->isTerminal());
        $this->assertTrue(PaymentStatus::Dibatalkan->isTerminal());
        $this->assertFalse(PaymentStatus::Menunggu->isTerminal());

        $this->assertSame('Tunai', PaymentMethod::Tunai->label());
        $this->assertSame('QRIS', PaymentMethod::Qris->label());
        $this->assertSame('Transfer', PaymentMethod::Transfer->label());

        $this->assertSame('Online', OrderType::Online->label());
        $this->assertSame('Walk-in', OrderType::WalkIn->label());
    }

    public function test_enum_labels_have_english_translations(): void
    {
        $this->app->setLocale('en');

        $this->assertSame('Awaiting Confirmation', OrderStatus::MenungguKonfirmasi->label());
        $this->assertSame('Pending', PaymentStatus::Menunggu->label());
        $this->assertSame('Paid', PaymentStatus::Lunas->label());
        $this->assertSame('Cash', PaymentMethod::Tunai->label());
        $this->assertSame('Bank Transfer', PaymentMethod::Transfer->label());
        $this->assertSame('Walk-in', OrderType::WalkIn->label());
    }

    public function test_order_casts_status_type_and_money(): void
    {
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::Diproses,
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 25000,
        ]);

        $this->assertSame(OrderStatus::Diproses, $order->status_pesanan);
        $this->assertSame(OrderType::Online, $order->tipe_pesanan);
        $this->assertSame('25000.00', $order->total_harga);
        $this->assertSame('Diproses', $order->status_label);
    }

    public function test_item_and_payment_casts(): void
    {
        $order = $this->createOrder();
        $menu = MenuItem::factory()->create();

        $item = $this->createOrderItem($order, $menu, [
            'jumlah' => 3,
            'harga_satuan' => 12000,
            'subtotal' => 36000,
        ]);

        $payment = $this->createPayment($order, [
            'metode_bayar' => PaymentMethod::Qris,
            'status_bayar' => PaymentStatus::Lunas,
            'waktu_bayar' => now(),
        ]);

        $this->assertSame(3, $item->jumlah);
        $this->assertSame('12000.00', $item->harga_satuan);
        $this->assertSame('36000.00', $item->subtotal);
        $this->assertSame(PaymentMethod::Qris, $payment->metode_bayar);
        $this->assertSame(PaymentStatus::Lunas, $payment->status_bayar);
        $this->assertNotNull($payment->waktu_bayar);
    }

    public function test_relationships_are_defined(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder([
            'user_id' => $pemesan->id,
            'kasir_id' => $kasir->id,
        ]);
        $menu = MenuItem::factory()->create();
        $item = $this->createOrderItem($order, $menu);
        $payment = $this->createPayment($order);
        $log = $this->createStatusLog($order, $kasir);

        $this->assertTrue($order->pemesan->is($pemesan));
        $this->assertTrue($order->kasir->is($kasir));
        $this->assertTrue($order->items->contains($item));
        $this->assertTrue($order->payment->is($payment));
        $this->assertTrue($order->statusLogs->contains($log));

        $this->assertTrue($pemesan->orders->contains($order));
        $this->assertTrue($kasir->handledOrders->contains($order));
        $this->assertTrue($kasir->statusLogs->contains($log));

        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->menu->is($menu));
        $this->assertTrue($payment->order->is($order));
        $this->assertTrue($log->order->is($order));
        $this->assertTrue($log->user->is($kasir));
    }

    public function test_status_log_casts_and_uses_created_at_only(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder();
        $log = $this->createStatusLog($order, $kasir, [
            'status_baru' => OrderStatus::Diproses,
        ]);

        $this->assertNull($log->status_lama);
        $this->assertSame(OrderStatus::Diproses, $log->status_baru);
        $this->assertNotNull($log->created_at);
        $this->assertNull(OrderStatusLog::UPDATED_AT);
    }

    public function test_active_and_terminal_scopes(): void
    {
        $activeIds = [];
        foreach ([OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, OrderStatus::SiapDiambil] as $status) {
            $activeIds[] = $this->createOrder(['status_pesanan' => $status])->id;
        }

        $terminalIds = [];
        foreach ([OrderStatus::Selesai, OrderStatus::Dibatalkan] as $status) {
            $terminalIds[] = $this->createOrder(['status_pesanan' => $status])->id;
        }

        $this->assertEqualsCanonicalizing($activeIds, Order::active()->pluck('id')->all());
        $this->assertEqualsCanonicalizing($terminalIds, Order::terminal()->pluck('id')->all());
    }

    public function test_today_scope_uses_display_timezone(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));

        try {
            $timezone = config('app.display_timezone');
            $start = now($timezone)->startOfDay();
            $end = now($timezone)->endOfDay();

            $includedAtStart = $this->createOrder();
            $includedAtEnd = $this->createOrder();
            $excluded = $this->createOrder();

            DB::table('orders')->where('id', $includedAtStart->id)->update([
                'created_at' => $start->copy()->utc(),
            ]);
            DB::table('orders')->where('id', $includedAtEnd->id)->update([
                'created_at' => $end->copy()->utc(),
            ]);
            DB::table('orders')->where('id', $excluded->id)->update([
                'created_at' => $start->copy()->subSecond()->utc(),
            ]);

            $ids = Order::today()->pluck('id')->all();

            $this->assertContains($includedAtStart->id, $ids);
            $this->assertContains($includedAtEnd->id, $ids);
            $this->assertNotContains($excluded->id, $ids);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_completed_paid_scope_only_returns_completed_and_paid(): void
    {
        $completedPaid = $this->createOrder(['status_pesanan' => OrderStatus::Selesai]);
        $this->createPayment($completedPaid, ['status_bayar' => PaymentStatus::Lunas]);

        $completedPending = $this->createOrder(['status_pesanan' => OrderStatus::Selesai]);
        $this->createPayment($completedPending, ['status_bayar' => PaymentStatus::Menunggu]);

        $processingPaid = $this->createOrder(['status_pesanan' => OrderStatus::Diproses]);
        $this->createPayment($processingPaid, ['status_bayar' => PaymentStatus::Lunas]);

        $cancelled = $this->createOrder(['status_pesanan' => OrderStatus::Dibatalkan]);
        $this->createPayment($cancelled, ['status_bayar' => PaymentStatus::Dibatalkan]);

        $this->createOrder(['status_pesanan' => OrderStatus::Selesai]);

        $this->assertSame([$completedPaid->id], Order::completedPaid()->pluck('id')->all());
    }

    public function test_relationships_can_be_eager_loaded_without_extra_queries(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder([
            'user_id' => $pemesan->id,
            'kasir_id' => $kasir->id,
        ]);
        $menu = MenuItem::factory()->create();
        $this->createOrderItem($order, $menu);
        $this->createPayment($order);
        $this->createStatusLog($order, $kasir);

        $orders = Order::with([
            'pemesan',
            'kasir',
            'items.menu',
            'payment',
            'statusLogs.user',
        ])->get();

        DB::enableQueryLog();
        DB::flushQueryLog();

        foreach ($orders as $loaded) {
            $loaded->pemesan?->nama_lengkap;
            $loaded->kasir?->nama_lengkap;
            $loaded->payment?->status_bayar;

            foreach ($loaded->items as $item) {
                $item->menu->nama_menu;
            }

            foreach ($loaded->statusLogs as $log) {
                $log->user->nama_lengkap;
            }
        }

        $this->assertSame([], DB::getQueryLog());

        DB::disableQueryLog();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->orderSequence),
            'nama_pemesan' => 'Rina',
            'tipe_pesanan' => OrderType::WalkIn,
            'total_harga' => 20000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrderItem(Order $order, MenuItem $menu, array $overrides = []): OrderItem
    {
        return OrderItem::create(array_merge([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'jumlah' => 2,
            'harga_satuan' => 10000,
            'subtotal' => 20000,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPayment(Order $order, array $overrides = []): Payment
    {
        return Payment::create(array_merge([
            'order_id' => $order->id,
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createStatusLog(Order $order, User $user, array $overrides = []): OrderStatusLog
    {
        return OrderStatusLog::create(array_merge([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'status_lama' => null,
            'status_baru' => OrderStatus::MenungguKonfirmasi,
        ], $overrides));
    }
}

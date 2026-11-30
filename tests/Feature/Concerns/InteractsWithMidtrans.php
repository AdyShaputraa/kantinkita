<?php

namespace Tests\Feature\Concerns;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

trait InteractsWithMidtrans
{
    protected function configureMidtrans(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test');
        config()->set('services.midtrans.client_key', 'SB-Mid-client-test');
        config()->set('services.midtrans.is_production', false);
        config()->set('services.midtrans.expiry_minutes', 30);
    }

    protected function createMidtransOrder(
        ?User $owner = null,
        PaymentStatus $paymentStatus = PaymentStatus::Menunggu,
        OrderStatus $orderStatus = OrderStatus::MenungguKonfirmasi,
        PaymentMethod $method = PaymentMethod::Midtrans,
        int $price = 10000,
        int $quantity = 2,
    ): Order {
        $owner ??= User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create(['harga' => $price, 'stok' => 20]);
        $code = 'KNT-TEST-'.Str::upper(Str::random(6));

        $order = Order::create([
            'kode_pesanan' => $code,
            'user_id' => $owner->id,
            'kasir_id' => null,
            'nama_pemesan' => $owner->nama_lengkap,
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => $price * $quantity,
            'status_pesanan' => $orderStatus,
            'catatan_pesanan' => null,
        ]);

        $order->items()->create([
            'menu_id' => $menu->id,
            'jumlah' => $quantity,
            'harga_satuan' => $price,
            'subtotal' => $price * $quantity,
        ]);

        $order->payment()->create([
            'metode_bayar' => $method,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas ? now() : null,
            'midtrans_order_id' => $method === PaymentMethod::Midtrans ? $code : null,
            'snap_expires_at' => $method === PaymentMethod::Midtrans && $paymentStatus === PaymentStatus::Menunggu
                ? now()->addMinutes(30)
                : null,
        ]);

        $order->statusLogs()->create([
            'user_id' => $owner->id,
            'actor_type' => 'user',
            'status_lama' => null,
            'status_baru' => OrderStatus::MenungguKonfirmasi,
        ]);

        // Simulasikan stok yang sudah dipesan agar pengembalian dapat diuji.
        $menu->decrement('stok', $quantity);

        return $order->fresh(['payment', 'items.menu', 'pemesan']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function midtransPayload(Order $order, array $overrides = []): array
    {
        $gross = (string) ($overrides['gross_amount'] ?? number_format((float) $order->total_harga, 2, '.', ''));
        $statusCode = (string) ($overrides['status_code'] ?? '200');

        return array_merge([
            'order_id' => $order->kode_pesanan,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'signature_key' => $this->midtransSignature($order->kode_pesanan, $statusCode, $gross),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'trx-'.Str::lower(Str::random(8)),
            'transaction_time' => now()->format('Y-m-d H:i:s'),
        ], $overrides);
    }

    protected function midtransSignature(string $orderId, string $statusCode, string $gross): string
    {
        return hash('sha512', $orderId.$statusCode.$gross.'SB-Mid-server-test');
    }

    /**
     * @param  array<string, mixed>  $status
     */
    protected function fakeMidtransStatus(array $status, int $code = 200): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response($status, $code),
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-test-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v3/redirection/snap-test-token',
            ], 201),
        ]);
    }
}

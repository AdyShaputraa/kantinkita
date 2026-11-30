<?php

namespace App\Services\Midtrans;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SnapClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'))
            && filled(config('services.midtrans.client_key'));
    }

    public function clientKey(): string
    {
        return (string) config('services.midtrans.client_key');
    }

    public function scriptUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * @return array{token: string, redirect_url: string|null, expires_at: Carbon}
     */
    public function createTransaction(Order $order): array
    {
        $order->loadMissing(['items.menu', 'pemesan']);

        $amount = $this->integerAmount($order);
        $duration = $this->expiryMinutes();

        /** @var User|null $pemesan */
        $pemesan = $order->pemesan;

        $payload = [
            'transaction_details' => [
                'order_id' => $order->kode_pesanan,
                'gross_amount' => $amount,
            ],
            'customer_details' => array_filter([
                'first_name' => Str::limit($order->nama_pemesan, 50, ''),
                'email' => $pemesan?->email,
            ]),
            'callbacks' => [
                'finish' => route('orders.show', $order),
                'unfinish' => route('orders.show', $order),
                'error' => route('orders.show', $order),
            ],
            'expiry' => [
                'start_time' => now((string) config('app.display_timezone', 'Asia/Jakarta'))->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $duration,
            ],
        ];

        $itemDetails = $this->itemDetails($order, $amount);

        if ($itemDetails !== []) {
            $payload['item_details'] = $itemDetails;
        }

        try {
            $response = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($this->snapBaseUrl().'/snap/v1/transactions', $payload);
        } catch (ConnectionException $exception) {
            throw new MidtransException(__('Tidak dapat menghubungi Midtrans.'), 502, $exception);
        }

        if ($response->failed()) {
            throw new MidtransException(
                __('Midtrans menolak pembuatan sesi pembayaran.'),
                $response->serverError() ? 502 : 422,
            );
        }

        $token = $response->json('token');

        if (! is_string($token) || $token === '') {
            throw new MidtransException(__('Midtrans tidak mengembalikan token pembayaran.'), 502);
        }

        return [
            'token' => $token,
            'redirect_url' => $response->json('redirect_url'),
            'expires_at' => now()->addMinutes($duration),
        ];
    }

    /**
     * @return array<string, mixed>|null Null ketika transaksi belum memilih metode pembayaran.
     */
    public function getStatus(string $orderId): ?array
    {
        try {
            $response = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->get($this->apiBaseUrl().'/v2/'.rawurlencode($orderId).'/status');
        } catch (ConnectionException $exception) {
            throw new MidtransException(__('Tidak dapat menghubungi Midtrans.'), 502, $exception);
        }

        if ($response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            throw new MidtransException(
                __('Midtrans gagal mengembalikan status transaksi.'),
                $response->serverError() ? 502 : 400,
            );
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    public function expire(string $orderId): void
    {
        try {
            $response = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(10)
                ->post($this->apiBaseUrl().'/v2/'.rawurlencode($orderId).'/expire');
        } catch (ConnectionException $exception) {
            throw new MidtransException(__('Tidak dapat menghubungi Midtrans.'), 502, $exception);
        }

        if ($response->failed() && $response->status() !== 404) {
            throw new MidtransException(
                __('Midtrans gagal membatalkan sesi pembayaran.'),
                $response->serverError() ? 502 : 400,
            );
        }
    }

    /**
     * Status transaksi melalui Snap API. Endpoint ini tetap bekerja ketika
     * Core API status membalas 403 untuk akun yang sama.
     *
     * @return array<string, mixed>|null
     */
    public function getSnapStatus(string $snapToken): ?array
    {
        try {
            $response = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->get($this->snapBaseUrl().'/snap/v1/transactions/'.rawurlencode($snapToken).'/status');
        } catch (ConnectionException $exception) {
            throw new MidtransException(__('Tidak dapat menghubungi Midtrans.'), 502, $exception);
        }

        if ($response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            throw new MidtransException(
                __('Midtrans gagal mengembalikan status transaksi.'),
                $response->status() === 403 ? 403 : ($response->serverError() ? 502 : 400),
            );
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPaymentStatus(Payment $payment): ?array
    {
        if (filled($payment->snap_token)) {
            try {
                return $this->getSnapStatus((string) $payment->snap_token);
            } catch (MidtransException $exception) {
                if (! in_array($exception->httpStatus(), [400, 403], true)) {
                    throw $exception;
                }
            }
        }

        $orderId = $payment->midtrans_order_id;

        if (! is_string($orderId) || $orderId === '') {
            $orderId = $payment->order?->kode_pesanan;
        }

        if (! is_string($orderId) || $orderId === '') {
            return null;
        }

        return $this->getStatus($orderId);
    }

    public function isValidSignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey());

        return hash_equals($expected, $signature);
    }

    private function integerAmount(Order $order): int
    {
        $total = (string) $order->total_harga;
        $amount = (int) $total;

        if (bccomp($total, (string) $amount, 2) !== 0) {
            throw new MidtransException(__('Midtrans hanya mendukung total pesanan dalam rupiah bulat.'), 422);
        }

        return $amount;
    }

    /**
     * Item detail hanya dikirim bila semua harga bulat dan jumlahnya cocok.
     *
     * @return array<int, array{id: string, price: int, quantity: int, name: string}>
     */
    private function itemDetails(Order $order, int $amount): array
    {
        $items = [];
        $sum = 0;

        foreach ($order->items as $item) {
            $price = (int) $item->harga_satuan;

            if (bccomp((string) $item->harga_satuan, (string) $price, 2) !== 0) {
                return [];
            }

            $sum += $price * $item->jumlah;

            $items[] = [
                'id' => (string) $item->menu_id,
                'price' => $price,
                'quantity' => $item->jumlah,
                'name' => Str::limit($item->menu->nama_menu, 50, ''),
            ];
        }

        return $sum === $amount ? $items : [];
    }

    private function expiryMinutes(): int
    {
        return max(5, (int) config('services.midtrans.expiry_minutes', 30));
    }

    private function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    private function snapBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    private function apiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function serverKey(): string
    {
        $key = config('services.midtrans.server_key');

        if (! is_string($key) || $key === '') {
            throw new MidtransException(__('Kredensial Midtrans belum diatur.'), 503);
        }

        return $key;
    }
}

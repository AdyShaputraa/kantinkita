<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\PaymentSynchronizer;
use App\Services\Midtrans\SnapClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MidtransSnapController extends Controller
{
    public function token(Order $order, SnapClient $client): JsonResponse
    {
        Gate::authorize('payWithMidtrans', $order);

        $payment = $order->payment;

        if (! $payment instanceof Payment) {
            return response()->json(['message' => __('Detail pembayaran belum tercatat.')], 404);
        }

        if (! $client->isConfigured()) {
            return response()->json(['message' => __('Midtrans belum dikonfigurasi.')], 503);
        }

        if (filled($payment->snap_token)) {
            if ($payment->snap_expires_at !== null && $payment->snap_expires_at->isFuture()) {
                return response()->json([
                    'token' => $payment->snap_token,
                    'redirect_url' => $payment->snap_redirect_url,
                    'expires_at' => $payment->snap_expires_at->toIso8601String(),
                    ...$this->paymentPayload($order, $payment),
                ]);
            }

            return response()->json([
                'message' => __('Sesi pembayaran Midtrans sudah kedaluwarsa.'),
            ], 422);
        }

        try {
            $transaction = $client->createTransaction($order);
        } catch (MidtransException $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->httpStatus() === 422
                    ? $exception->getMessage()
                    : __('Pembayaran Midtrans sedang tidak tersedia. Coba lagi.'),
            ], $exception->httpStatus());
        }

        $payment->forceFill([
            'midtrans_order_id' => $payment->midtrans_order_id ?? $order->kode_pesanan,
            'snap_token' => $transaction['token'],
            'snap_redirect_url' => $transaction['redirect_url'],
            'snap_expires_at' => $transaction['expires_at'],
        ])->save();

        return response()->json([
            'token' => $transaction['token'],
            'redirect_url' => $transaction['redirect_url'],
            'expires_at' => $transaction['expires_at']->toIso8601String(),
            ...$this->paymentPayload($order, $payment->fresh()),
        ]);
    }

    public function status(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $payment = $order->payment;

        if (! $payment instanceof Payment) {
            return response()->json(['status' => null], 404);
        }

        return response()->json($this->paymentPayload($order, $payment));
    }

    public function sync(Order $order, SnapClient $client, PaymentSynchronizer $synchronizer): JsonResponse
    {
        Gate::authorize('view', $order);

        $payment = $order->payment;

        if (! $payment instanceof Payment
            || ! $payment->isMidtrans()
            || $payment->midtrans_order_id === null) {
            return response()->json(['message' => __('Sesi pembayaran Midtrans belum dibuat.')], 404);
        }

        if (! $client->isConfigured()) {
            return response()->json(['message' => __('Midtrans belum dikonfigurasi.')], 503);
        }

        try {
            $status = $client->getStatus($payment->midtrans_order_id);
        } catch (MidtransException $exception) {
            report($exception);

            return response()->json([
                'message' => __('Status pembayaran belum dapat diperiksa.'),
            ], $exception->httpStatus());
        }

        if ($status !== null) {
            $synchronizer->apply($payment, $status, 'midtrans_status_api', true);
        }

        return response()->json($this->paymentPayload($order, $payment->fresh()));
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentPayload(Order $order, Payment $payment): array
    {
        return [
            'status' => $payment->status_bayar->value,
            'label' => $payment->status_bayar->label(),
            'method' => $payment->metode_bayar->value,
            'channel' => $payment->midtransChannelLabel(),
            'midtrans_status' => $payment->midtrans_transaction_status,
            'expires_at' => $payment->snap_expires_at?->toIso8601String(),
            'paid_at' => $payment->waktu_bayar?->toIso8601String(),
            'can_pay' => $payment->metode_bayar === PaymentMethod::Midtrans
                && $payment->status_bayar === PaymentStatus::Menunggu
                && $order->status_pesanan === OrderStatus::MenungguKonfirmasi,
        ];
    }
}

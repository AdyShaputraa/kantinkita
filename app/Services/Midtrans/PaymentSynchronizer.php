<?php

namespace App\Services\Midtrans;

use App\Enums\MidtransOutcome;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;

class PaymentSynchronizer
{
    public function __construct(
        private readonly StatusMapper $mapper,
        private readonly OrderService $orders,
    ) {}

    /**
     * Terapkan payload Midtrans secara idempoten.
     *
     * @param  array<string, mixed>  $payload
     */
    public function apply(
        Payment $payment,
        array $payload,
        string $source,
        bool $signatureValid = true,
    ): MidtransOutcome {
        $outcome = $this->mapper->outcome($payload);
        $wasPaid = $payment->status_bayar === PaymentStatus::Lunas;

        if ($outcome === MidtransOutcome::Cancelled) {
            $this->cancelPendingOrder($payment);
        }

        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));

        return DB::transaction(function () use (
            $payment,
            $payload,
            $source,
            $signatureValid,
            $outcome,
            $wasPaid,
            $transactionStatus,
        ): MidtransOutcome {
            /** @var Payment $locked */
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            $updates = [
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $locked->midtrans_transaction_id,
                'midtrans_payment_type' => $payload['payment_type'] ?? $locked->midtrans_payment_type,
                'midtrans_transaction_status' => $transactionStatus !== '' ? $transactionStatus : $locked->midtrans_transaction_status,
                'midtrans_fraud_status' => $payload['fraud_status'] ?? $locked->midtrans_fraud_status,
                'midtrans_status_code' => isset($payload['status_code'])
                    ? (string) $payload['status_code']
                    : $locked->midtrans_status_code,
            ];

            $event = $outcome->value;

            if ($outcome === MidtransOutcome::Paid) {
                if ($locked->status_bayar === PaymentStatus::Dibatalkan) {
                    $event = 'settlement_after_cancel';
                } else {
                    $updates['status_bayar'] = PaymentStatus::Lunas;
                    $updates['waktu_bayar'] = $locked->waktu_bayar ?? now();
                }
            }

            if ($outcome === MidtransOutcome::Cancelled) {
                if ($wasPaid) {
                    $event = 'reversal_after_paid';
                } else {
                    $updates['status_bayar'] = PaymentStatus::Dibatalkan;
                }
            }

            $locked->forceFill($updates)->save();

            $locked->events()->create([
                'source' => $source,
                'event' => $event,
                'transaction_status' => $transactionStatus !== '' ? $transactionStatus : null,
                'status_code' => isset($payload['status_code']) ? (string) $payload['status_code'] : null,
                'gross_amount' => isset($payload['gross_amount']) ? (string) $payload['gross_amount'] : null,
                'signature_valid' => $signatureValid,
                'payload' => $payload,
            ]);

            return $outcome;
        }, 3);
    }

    /**
     * Catat notifikasi yang ditolak tanpa mengubah status pembayaran.
     *
     * @param  array<string, mixed>  $payload
     */
    public function logRejected(Payment $payment, array $payload, string $event, bool $signatureValid): void
    {
        $payment->events()->create([
            'source' => 'midtrans_notification',
            'event' => $event,
            'transaction_status' => isset($payload['transaction_status']) ? (string) $payload['transaction_status'] : null,
            'status_code' => isset($payload['status_code']) ? (string) $payload['status_code'] : null,
            'gross_amount' => isset($payload['gross_amount']) ? (string) $payload['gross_amount'] : null,
            'signature_valid' => $signatureValid,
            'payload' => $payload,
        ]);
    }

    private function cancelPendingOrder(Payment $payment): void
    {
        $order = $payment->order;

        if (! $order instanceof Order || $order->status_pesanan !== OrderStatus::MenungguKonfirmasi) {
            return;
        }

        $this->orders->cancelBySystem($order);
    }
}

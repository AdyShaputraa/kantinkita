<?php

namespace App\Services\Midtrans;

use App\Models\Payment;
use Illuminate\Support\Facades\Log;

class NotificationHandler
{
    public function __construct(
        private readonly SnapClient $client,
        private readonly PaymentSynchronizer $synchronizer,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return int HTTP status untuk Midtrans
     */
    public function handle(array $payload): int
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            Log::warning('Notifikasi Midtrans tidak lengkap.', ['payload' => $payload]);

            return 400;
        }

        $payment = Payment::query()->where('midtrans_order_id', $orderId)->first();

        if (! $payment instanceof Payment) {
            Log::warning('Notifikasi Midtrans untuk pesanan yang tidak dikenal.', ['order_id' => $orderId]);

            return 404;
        }

        if (! $this->client->isValidSignature($orderId, $statusCode, $grossAmount, $signature)) {
            $this->synchronizer->logRejected($payment, $payload, 'invalid_signature', false);

            return 403;
        }

        $order = $payment->order;

        if ($order === null || bccomp($grossAmount, (string) $order->total_harga, 2) !== 0) {
            $this->synchronizer->logRejected($payment, $payload, 'amount_mismatch', true);

            return 400;
        }

        try {
            $status = $this->client->getPaymentStatus($payment);
        } catch (MidtransException $exception) {
            Log::error('Challenge status Midtrans gagal.', [
                'order_id' => $orderId,
                'message' => $exception->getMessage(),
            ]);

            return 500;
        }

        if ($status === null) {
            $this->synchronizer->logRejected($payment, $payload, 'status_not_found', true);

            return 200;
        }

        if (bccomp((string) ($status['gross_amount'] ?? '0'), $grossAmount, 2) !== 0) {
            $this->synchronizer->logRejected($payment, $status, 'challenge_amount_mismatch', true);

            return 400;
        }

        $this->synchronizer->apply($payment, $status, 'midtrans_notification', true);

        return 200;
    }
}

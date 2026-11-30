<?php

namespace App\Services\Midtrans;

use App\Enums\MidtransOutcome;

class StatusMapper
{
    /**
     * Petakan payload notifikasi atau status Midtrans ke hasil aplikasi.
     *
     * @param  array<string, mixed>  $payload
     */
    public function outcome(array $payload): MidtransOutcome
    {
        $status = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraud = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
        $statusCode = (string) ($payload['status_code'] ?? '');

        if (in_array($status, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
            return MidtransOutcome::Review;
        }

        if (in_array($status, ['deny', 'cancel', 'expire', 'expired', 'failure'], true)) {
            return MidtransOutcome::Cancelled;
        }

        if (in_array($status, ['pending', 'authorize'], true)) {
            return MidtransOutcome::Pending;
        }

        if (in_array($status, ['capture', 'settlement'], true)) {
            if ($fraud === 'accept' && ($statusCode === '' || $statusCode === '200')) {
                return MidtransOutcome::Paid;
            }

            if ($fraud === 'deny') {
                return MidtransOutcome::Cancelled;
            }

            return MidtransOutcome::Pending;
        }

        return MidtransOutcome::Ignored;
    }
}

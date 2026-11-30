<?php

namespace App\Console\Commands;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\PaymentSynchronizer;
use App\Services\Midtrans\SnapClient;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class MidtransReconcile extends Command
{
    protected $signature = 'midtrans:reconcile {order? : Kode pesanan}';

    protected $description = 'Sinkronkan pembayaran Midtrans yang tertinggal dan kedaluwarsa';

    public function handle(SnapClient $client, PaymentSynchronizer $synchronizer): int
    {
        if (! $client->isConfigured()) {
            $this->warn('Kredensial Midtrans belum diatur. Rekonsiliasi dilewati.');

            return self::FAILURE;
        }

        $expiryMinutes = max(5, (int) config('services.midtrans.expiry_minutes', 30));
        $query = Payment::query()
            ->where('metode_bayar', PaymentMethod::Midtrans->value)
            ->with('order');

        if ($code = $this->argument('order')) {
            $query->where('midtrans_order_id', $code);
        } else {
            $query
                ->where('status_bayar', PaymentStatus::Menunggu->value)
                ->where(function (Builder $query) use ($expiryMinutes): void {
                    $query->where('snap_expires_at', '<=', now()->subMinutes(5))
                        ->orWhere(function (Builder $query) use ($expiryMinutes): void {
                            $query->whereNull('snap_expires_at')
                                ->where('created_at', '<=', now()->subMinutes($expiryMinutes + 5));
                        });
                });
        }

        $payments = $query->get();

        foreach ($payments as $payment) {
            if (! $payment->order || ! filled($payment->midtrans_order_id)) {
                continue;
            }

            try {
                $status = $client->getStatus($payment->midtrans_order_id);
            } catch (MidtransException $exception) {
                $this->error(sprintf('%s: %s', $payment->midtrans_order_id, $exception->getMessage()));

                continue;
            }

            if ($status !== null) {
                $synchronizer->apply($payment, $status, 'midtrans_status_api', true);
                $this->info(sprintf('%s: status Midtrans disinkronkan.', $payment->midtrans_order_id));

                continue;
            }

            $expired = $payment->snap_expires_at === null
                ? $payment->created_at->lte(now()->subMinutes($expiryMinutes + 5))
                : $payment->snap_expires_at->isPast();

            if (! $expired) {
                $this->line(sprintf('%s: belum kedaluwarsa.', $payment->midtrans_order_id));

                continue;
            }

            $synchronizer->apply($payment, [
                'order_id' => $payment->midtrans_order_id,
                'transaction_status' => 'expire',
                'status_code' => '200',
                'gross_amount' => (string) $payment->order->total_harga,
                'fraud_status' => 'accept',
            ], 'system_expiry', true);

            $this->info(sprintf('%s: sesi kedaluwarsa dan pesanan dibatalkan.', $payment->midtrans_order_id));
        }

        return self::SUCCESS;
    }
}

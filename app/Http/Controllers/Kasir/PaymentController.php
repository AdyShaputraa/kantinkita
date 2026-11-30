<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function verify(Order $order): RedirectResponse
    {
        $payment = $order->payment;

        if (! $payment instanceof Payment) {
            abort(404);
        }

        if (! $payment->metode_bayar->isManual()) {
            abort(403);
        }

        // Verifikasi ulang tidak mengubah waktu bayar yang sudah tercatat.
        if ($payment->status_bayar === PaymentStatus::Lunas) {
            return $this->alreadyPaid($order);
        }

        Gate::authorize('verifyPayment', $order);

        $result = DB::transaction(function () use ($payment): string {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status_bayar === PaymentStatus::Lunas) {
                return 'already';
            }

            if ($locked->status_bayar !== PaymentStatus::Menunggu) {
                return 'rejected';
            }

            $locked->forceFill([
                'status_bayar' => PaymentStatus::Lunas,
                'waktu_bayar' => now(),
            ])->save();

            return 'verified';
        });

        if ($result === 'already') {
            return $this->alreadyPaid($order);
        }

        if ($result === 'rejected') {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', __('Pembayaran tidak dapat diverifikasi karena statusnya sudah berubah.'));
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', __('Pembayaran pesanan :kode berhasil diverifikasi.', ['kode' => $order->kode_pesanan]));
    }

    private function alreadyPaid(Order $order): RedirectResponse
    {
        return redirect()
            ->route('orders.show', $order)
            ->with('status', __('Pembayaran pesanan :kode sudah lunas.', ['kode' => $order->kode_pesanan]));
    }
}

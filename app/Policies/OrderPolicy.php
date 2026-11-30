<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return match ($user->role) {
            UserRole::Admin, UserRole::Kasir => true,
            UserRole::Pemesan => $order->user_id === $user->id,
            UserRole::Dapur => in_array($order->status_pesanan, [
                OrderStatus::Diproses,
                OrderStatus::SiapDiambil,
            ], true),
        };
    }

    public function cancel(User $user, Order $order): bool
    {
        $payment = $this->payment($order);

        if ($payment instanceof Payment
            && $payment->metode_bayar === PaymentMethod::Midtrans
            && $payment->status_bayar === PaymentStatus::Lunas) {
            return false;
        }

        return ($user->role === UserRole::Admin || $user->role === UserRole::Kasir)
            && $order->status_pesanan === OrderStatus::MenungguKonfirmasi;
    }

    public function verifyPayment(User $user, Order $order): bool
    {
        $payment = $this->payment($order);

        return ($user->role === UserRole::Admin || $user->role === UserRole::Kasir)
            && $order->status_pesanan !== OrderStatus::Dibatalkan
            && $payment instanceof Payment
            && $payment->status_bayar === PaymentStatus::Menunggu
            && $payment->metode_bayar->isManual();
    }

    public function payWithMidtrans(User $user, Order $order): bool
    {
        $payment = $this->payment($order);

        return $user->role === UserRole::Pemesan
            && $order->user_id === $user->id
            && $order->status_pesanan === OrderStatus::MenungguKonfirmasi
            && $payment instanceof Payment
            && $payment->metode_bayar === PaymentMethod::Midtrans
            && $payment->status_bayar === PaymentStatus::Menunggu;
    }

    public function transitionTo(User $user, Order $order, OrderStatus $status): bool
    {
        if (! $order->status_pesanan->canTransitionTo($status)) {
            return false;
        }

        if ($status === OrderStatus::Diproses && $order->payment?->status_bayar !== PaymentStatus::Lunas) {
            return false;
        }

        return match ($user->role) {
            UserRole::Admin, UserRole::Kasir => true,
            UserRole::Dapur => $order->status_pesanan === OrderStatus::Diproses
                && $status === OrderStatus::SiapDiambil,
            UserRole::Pemesan => false,
        };
    }

    private function payment(Order $order): ?Payment
    {
        $payment = $order->relationLoaded('payment')
            ? $order->getRelation('payment')
            : $order->payment()->first();

        return $payment instanceof Payment ? $payment : null;
    }
}

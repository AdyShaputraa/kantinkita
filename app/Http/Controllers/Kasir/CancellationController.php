<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\SnapClient;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CancellationController extends Controller
{
    public function store(
        Request $request,
        Order $order,
        OrderService $orderService,
        SnapClient $client,
    ): RedirectResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        Gate::authorize('cancel', $order);

        $payment = $order->payment;

        if ($payment?->isMidtrans() && filled($payment->midtrans_order_id) && $client->isConfigured()) {
            try {
                $client->expire($payment->midtrans_order_id);
            } catch (MidtransException $exception) {
                report($exception);
            }
        }

        $orderService->transition($order, OrderStatus::Dibatalkan, $user);

        return redirect()
            ->route('kasir.orders.index')
            ->with('success', __('Pesanan :kode dibatalkan dan stok dikembalikan.', ['kode' => $order->kode_pesanan]));
    }
}

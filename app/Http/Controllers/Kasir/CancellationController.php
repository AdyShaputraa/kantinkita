<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CancellationController extends Controller
{
    public function store(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $orderService->transition($order, OrderStatus::Dibatalkan, $user);

        return redirect()
            ->route('kasir.orders.index')
            ->with('success', __('Pesanan :kode dibatalkan dan stok dikembalikan.', ['kode' => $order->kode_pesanan]));
    }
}

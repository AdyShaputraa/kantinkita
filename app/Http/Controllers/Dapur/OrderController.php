<?php

namespace App\Http\Controllers\Dapur;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function ready(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $orderService->transition($order, OrderStatus::SiapDiambil, $user);

        return redirect()
            ->route('dapur.queue')
            ->with('success', __('Pesanan :kode siap diambil.', ['kode' => $order->kode_pesanan]));
    }
}

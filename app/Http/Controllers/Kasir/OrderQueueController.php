<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderQueueController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()
            ->with('payment')
            ->today()
            ->active()
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('kasir.orders.index', [
            'orders' => $orders,
        ]);
    }

    public function process(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Diproses, $orderService, 'Pesanan :kode mulai diproses.');
    }

    public function ready(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::SiapDiambil, $orderService, 'Pesanan :kode siap diambil.');
    }

    public function complete(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Selesai, $orderService, 'Pesanan :kode selesai.');
    }

    public function cancel(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Dibatalkan, $orderService, 'Pesanan :kode dibatalkan dan stok dikembalikan.');
    }

    private function transition(
        Request $request,
        Order $order,
        OrderStatus $target,
        OrderService $orderService,
        string $message,
    ): RedirectResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $orderService->transition($order, $target, $user);

        return redirect()
            ->route('kasir.orders.index')
            ->with('success', __($message, ['kode' => $order->kode_pesanan]));
    }
}

<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\MenuCategory;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreWalkInOrderRequest;
use App\Models\MenuItem;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function createWalkIn(): View
    {
        $menus = MenuItem::query()
            ->tampilDiKatalog()
            ->orderBy('nama_menu')
            ->get();

        return view('kasir.orders.walk-in', [
            'menus' => $menus,
            'categories' => MenuCategory::cases(),
            'paymentMethods' => PaymentMethod::cashOnly(),
        ]);
    }

    public function storeWalkIn(StoreWalkInOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        $kasir = $request->user();

        if (! $kasir instanceof User) {
            abort(403);
        }

        $order = $orderService->createWalkIn($kasir, $request->validated());

        return redirect()
            ->route('kasir.orders.index')
            ->with('success', __('Pesanan :kode berhasil dibuat.', ['kode' => $order->kode_pesanan]));
    }
}

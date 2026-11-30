<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $order = $orderService->createOnline($user, $request->validated());

        return redirect()
            ->route('catalog.index')
            ->with('success', __('Pesanan :kode berhasil dibuat.', ['kode' => $order->kode_pesanan]));
    }
}

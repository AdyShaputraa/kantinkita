<?php

namespace App\Http\Controllers;

use App\Services\Midtrans\NotificationHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, NotificationHandler $handler): JsonResponse
    {
        $payload = $request->isJson() ? $request->json()->all() : $request->all();

        try {
            $status = $handler->handle($payload);
        } catch (Throwable $exception) {
            report($exception);
            $status = 500;
        }

        return response()->json([
            'status' => $status >= 200 && $status < 300 ? 'ok' : 'ignored',
        ], $status);
    }
}

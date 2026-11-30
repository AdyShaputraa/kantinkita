<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

$encoded = $argv[1] ?? '';
$decoded = base64_decode($encoded, true);
$payload = is_string($decoded) ? json_decode($decoded, true) : null;

if (! is_array($payload)) {
    fwrite(STDERR, "Payload worker tidak valid.\n");
    exit(2);
}

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$writeResult = static function (array $result) use ($payload): void {
    file_put_contents($payload['result'], json_encode($result, JSON_THROW_ON_ERROR));
};

try {
    $user = User::query()->findOrFail((int) $payload['user_id']);

    file_put_contents($payload['ready'], '1');

    $deadline = microtime(true) + 15;

    while (! file_exists($payload['go'])) {
        if (microtime(true) >= $deadline) {
            throw new RuntimeException('Worker tidak menerima sinyal mulai.');
        }

        usleep(5_000);
    }

    if (($payload['action'] ?? 'create') === 'cancel') {
        $order = Order::query()->findOrFail((int) $payload['order_id']);
        $app->make(OrderService::class)->transition($order, OrderStatus::Dibatalkan, $user);

        $writeResult(['status' => 'success']);
    } else {
        $order = $app->make(OrderService::class)->createOnline($user, [
            'items' => [
                ['menu_id' => (int) $payload['menu_id'], 'jumlah' => 1],
            ],
            'metode_bayar' => PaymentMethod::Tunai->value,
            'catatan_pesanan' => null,
        ]);

        $writeResult(['status' => 'success', 'kode' => $order->kode_pesanan]);
    }
} catch (Throwable $exception) {
    $message = $exception instanceof ValidationException
        ? collect($exception->errors())->flatten()->implode(' ')
        : $exception->getMessage();

    $writeResult([
        'status' => 'failed',
        'class' => $exception::class,
        'message' => $message,
    ]);
}

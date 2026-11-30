<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Services\OrderCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_first_code_for_the_day(): void
    {
        $this->freezeAt('2026-11-30 10:00:00');

        $this->assertSame('KNT-20261130-001', $this->generator()->generate());
    }

    public function test_codes_increment_within_the_same_day(): void
    {
        $this->freezeAt('2026-11-30 10:00:00');
        $generator = $this->generator();

        foreach ([1, 2, 3] as $sequence) {
            $code = $generator->generate();

            $this->assertMatchesRegularExpression('/^KNT-\d{8}-\d{3,4}$/', $code);
            $this->assertSame(sprintf('KNT-20261130-%03d', $sequence), $code);

            $this->persistOrder($code);
        }
    }

    public function test_prefix_changes_at_local_midnight(): void
    {
        $this->freezeAt('2026-11-30 23:59:00');

        $beforeMidnight = $this->generator()->generate();
        $this->persistOrder($beforeMidnight);
        $this->assertSame('KNT-20261130-001', $beforeMidnight);

        $this->freezeAt('2026-12-01 00:01:00');

        $this->assertSame('KNT-20261201-001', $this->generator()->generate());
    }

    public function test_sequence_does_not_continue_from_previous_day(): void
    {
        $this->freezeAt('2026-11-29 10:00:00');
        $this->persistOrder('KNT-20261129-050');

        $this->freezeAt('2026-11-30 10:00:00');

        $this->assertSame('KNT-20261130-001', $this->generator()->generate());
    }

    public function test_sequence_overflows_to_four_digits(): void
    {
        $this->freezeAt('2026-11-30 10:00:00');
        $this->persistOrder('KNT-20261130-999');

        $this->assertSame('KNT-20261130-1000', $this->generator()->generate());
    }

    public function test_four_digit_sequence_continues_after_overflow(): void
    {
        $this->freezeAt('2026-11-30 10:00:00');
        $this->persistOrder('KNT-20261130-999');
        $this->persistOrder('KNT-20261130-1000');

        $this->assertSame('KNT-20261130-1001', $this->generator()->generate());
    }

    public function test_fifty_sequential_codes_are_unique(): void
    {
        $this->freezeAt('2026-11-30 10:00:00');
        $generator = $this->generator();
        $codes = [];

        for ($i = 0; $i < 50; $i++) {
            $code = $generator->generate();
            $this->persistOrder($code);
            $codes[] = $code;
        }

        $this->assertCount(50, array_unique($codes));
        $this->assertSame('KNT-20261130-050', end($codes));
        $this->assertSame(50, Order::query()->count());
    }

    public function test_existing_codes_are_not_reused(): void
    {
        $this->freezeAt('2026-11-30 10:00:00');
        $this->persistOrder('KNT-20261130-001');
        $this->persistOrder('KNT-20261130-002');

        $this->assertSame('KNT-20261130-003', $this->generator()->generate());
    }

    private function generator(): OrderCodeGenerator
    {
        return app(OrderCodeGenerator::class);
    }

    private function freezeAt(string $dateTime): void
    {
        Carbon::setTestNow(Carbon::parse($dateTime, 'Asia/Jakarta'));
    }

    private function persistOrder(string $code): Order
    {
        return Order::create([
            'kode_pesanan' => $code,
            'nama_pemesan' => 'Rina',
            'tipe_pesanan' => OrderType::WalkIn,
            'total_harga' => 20000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
        ]);
    }
}

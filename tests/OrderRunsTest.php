<?php

declare(strict_types=1);

use App\Models\Order;
use PHPUnit\Framework\TestCase;

/**
 * Lot ids used: 12 = Phase 1 Lot 12, 3 = Phase 1 Lot 3,
 * 37 = Phase 3 Lot 7, 20 = Phase 2 Lot 5.
 */
final class OrderRunsTest extends TestCase
{
    private const TEST_DATE = '2030-01-15'; // far future: never collides with seeds

    protected function setUp(): void
    {
        // Keep runs idempotent: clear this test date's orders (items cascade).
        \App\Core\Database::conn()
            ->prepare('DELETE FROM orders WHERE delivery_date = ?')
            ->execute([self::TEST_DATE]);
    }

    private function makeOrder(int $lotId, string $slot = '18:00'): int
    {
        return Order::create(
            2,
            [['product_id' => 20, 'quantity' => 1, 'price' => 200.0]],
            $lotId,
            null,
            self::TEST_DATE,
            $slot
        );
    }

    public function testCreateStoresRun(): void
    {
        $orderId = $this->makeOrder(12, '15:00');

        $order = Order::find($orderId);

        $this->assertSame(self::TEST_DATE, $order['delivery_date']);
        $this->assertSame('15:00', $order['delivery_slot']);
        $this->assertSame(1, (int) $order['delivery_phase']);
        $this->assertSame(12, (int) $order['delivery_lot_number']);
    }

    public function testRunClustersGroupsByPhase(): void
    {
        $this->makeOrder(12); // Phase 1
        $this->makeOrder(3);  // Phase 1
        $this->makeOrder(37); // Phase 3

        $clusters = Order::runClusters(self::TEST_DATE, '18:00');

        $this->assertSame(3, $clusters['total']);
        $this->assertCount(2, $clusters['phases'][1]);
        $this->assertCount(1, $clusters['phases'][3]);
        $this->assertSame([1, 3], array_keys($clusters['phases']));
    }

    public function testBoardCountsShapeAndExclusions(): void
    {
        $this->makeOrder(12); // Phase 1
        $this->makeOrder(3);  // Phase 1
        $this->makeOrder(37); // Phase 3
        Order::cancel($this->makeOrder(20, '11:00')); // Phase 2, cancelled

        $counts = Order::boardCounts(self::TEST_DATE);

        $this->assertSame(['11:00', '15:00', '18:00'], array_keys($counts));
        // Cancelled order must not appear on the board.
        $this->assertArrayNotHasKey(2, $counts['11:00']['phases']);
        $this->assertSame(0, $counts['11:00']['total']);
        $this->assertSame(3, $counts['18:00']['total']);
        $this->assertSame([1 => 2, 3 => 1], $counts['18:00']['phases']);
    }
}

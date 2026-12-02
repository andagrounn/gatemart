<?php

declare(strict_types=1);

use App\Models\Order;
use PHPUnit\Framework\TestCase;

final class OrderRunsTest extends TestCase
{
    private const TEST_DATE = '2030-01-15'; // far future: never collides with seeds

    public function testCreateStoresRun(): void
    {
        $orderId = Order::create(
            2,
            [['product_id' => 1, 'quantity' => 1, 'price' => 120.0]],
            'A-12',
            null,
            self::TEST_DATE,
            '15:00'
        );

        $order = Order::find($orderId);

        $this->assertSame(self::TEST_DATE, $order['delivery_date']);
        $this->assertSame('15:00', $order['delivery_slot']);
    }

    public function testRunClustersGroupsByBlock(): void
    {
        $mk = fn (string $unit) => Order::create(
            3,
            [['product_id' => 20, 'quantity' => 1, 'price' => 200.0]],
            $unit,
            null,
            self::TEST_DATE,
            '18:00'
        );
        $mk('A-01');
        $mk('A-02');
        $mk('C-09');

        $clusters = Order::runClusters(self::TEST_DATE, '18:00');

        $this->assertSame(3, $clusters['total']);
        $this->assertCount(2, $clusters['blocks']['A']);
        $this->assertCount(1, $clusters['blocks']['C']);
        $this->assertSame(['A', 'C'], array_keys($clusters['blocks']));
    }

    public function testBoardCountsShapeAndExclusions(): void
    {
        $cancelledId = Order::create(
            2,
            [['product_id' => 1, 'quantity' => 1, 'price' => 120.0]],
            'B-05',
            null,
            self::TEST_DATE,
            '11:00'
        );
        Order::cancel($cancelledId);

        $counts = Order::boardCounts(self::TEST_DATE);

        $this->assertSame(['11:00', '15:00', '18:00'], array_keys($counts));
        // Cancelled order must not appear on the board.
        $this->assertArrayNotHasKey('B', $counts['11:00']['blocks']);
        $this->assertSame(0, $counts['11:00']['total']);
        // The 18:00 orders from the previous test are counted.
        $this->assertGreaterThanOrEqual(3, $counts['18:00']['total']);
        $this->assertGreaterThanOrEqual(2, $counts['18:00']['blocks']['A']);
    }
}

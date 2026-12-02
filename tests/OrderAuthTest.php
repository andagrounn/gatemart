<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Order;
use PHPUnit\Framework\TestCase;

/**
 * Seeded orders: #1 (user 2, delivered), #2 (user 2, pending),
 * #3 (user 3, out_for_delivery).
 */
final class OrderAuthTest extends TestCase
{
    public function testResidentSeesOnlyOwnOrders(): void
    {
        $orders = Order::forUser(2);

        $this->assertNotEmpty($orders);
        foreach ($orders as $order) {
            $this->assertSame(2, (int) $order['user_id']);
        }
    }

    public function testFindForUserReturnsNullForOtherUsersOrder(): void
    {
        // Order #3 belongs to user 3; user 2 must not be able to load it.
        $this->assertNull(Order::findForUser(3, 2));
        $this->assertNotNull(Order::findForUser(3, 3));
    }

    public function testCancelRestoresStock(): void
    {
        $orderId = Order::create(
            3,
            [['product_id' => 15, 'quantity' => 2, 'price' => 800.0]],
            'C-07',
            null
        );

        $stockAfterOrder = $this->stockOf(15);

        Order::cancel($orderId);

        $this->assertSame('cancelled', Order::find($orderId)['status']);
        $this->assertSame($stockAfterOrder + 2, $this->stockOf(15));
    }

    public function testCancelBlockedWhenNotPending(): void
    {
        $this->expectException(RuntimeException::class);

        Order::cancel(1); // seeded order #1 is already delivered
    }

    public function testUpdateStatusRejectsUnknownStatus(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Order::updateStatus(2, 'teleported');
    }

    public function testAdminCancelViaStatusRestoresStock(): void
    {
        $orderId = Order::create(
            3,
            [['product_id' => 17, 'quantity' => 3, 'price' => 750.0]],
            'C-07',
            null
        );
        $stockAfterOrder = $this->stockOf(17);

        // Admin cancelling through the status pipeline must restore stock
        // exactly like a resident cancellation does.
        Order::updateStatus($orderId, 'cancelled');

        $this->assertSame('cancelled', Order::find($orderId)['status']);
        $this->assertSame($stockAfterOrder + 3, $this->stockOf(17));
    }

    public function testCancelledStatusTwiceDoesNotDoubleRestore(): void
    {
        $orderId = Order::create(
            3,
            [['product_id' => 19, 'quantity' => 2, 'price' => 320.0]],
            'C-07',
            null
        );

        Order::updateStatus($orderId, 'cancelled');
        $stockAfterCancel = $this->stockOf(19);

        Order::updateStatus($orderId, 'cancelled'); // idempotent

        $this->assertSame($stockAfterCancel, $this->stockOf(19));
    }

    private function stockOf(int $productId): int
    {
        $stmt = Database::conn()->prepare('SELECT stock_qty FROM products WHERE id = ?');
        $stmt->execute([$productId]);

        return (int) $stmt->fetch()['stock_qty'];
    }
}

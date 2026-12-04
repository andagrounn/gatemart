<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Order;
use PHPUnit\Framework\TestCase;

/**
 * Uses seeded products #1 Bananas @120 (stock 80) and #9 Milk @380.
 * Each test creates its own order for seeded resident #2 (Keisha).
 */
final class OrderCreateTest extends TestCase
{
    private function cartItems(): array
    {
        return [
            ['product_id' => 1, 'quantity' => 3, 'price' => 120.0],
            ['product_id' => 9, 'quantity' => 2, 'price' => 380.0],
        ];
    }

    private function stockOf(int $productId): int
    {
        $stmt = Database::conn()->prepare('SELECT stock_qty FROM products WHERE id = ?');
        $stmt->execute([$productId]);

        return (int) $stmt->fetch()['stock_qty'];
    }

    public function testCreatesOrderAndItemsWithSnapshotAndStockDecrement(): void
    {
        $stockBefore = $this->stockOf(1);

        $orderId = Order::create(2, $this->cartItems(), 12, 'Ring twice.');

        $order = Order::find($orderId);
        $this->assertNotNull($order);
        $this->assertSame('pending', $order['status']);
        $this->assertSame(1, (int) $order['delivery_phase']);   // lot 12 = Phase 1
        $this->assertSame(12, (int) $order['delivery_lot_number']);
        // total = 3*120 + 2*380 = 1120
        $this->assertSame(1120.0, (float) $order['total_amount']);

        $this->assertCount(2, $order['items']);
        $this->assertSame(120.0, (float) $order['items'][0]['unit_price']); // snapshot
        $this->assertSame(360.0, (float) $order['items'][0]['line_total']);

        $this->assertSame($stockBefore - 3, $this->stockOf(1)); // stock decremented
    }

    public function testRejectsOrderExceedingStock(): void
    {
        $this->expectException(RuntimeException::class);

        Order::create(2, [['product_id' => 8, 'quantity' => 9999, 'price' => 1400.0]], 8, null);
    }

    public function testStockUnchangedWhenOrderRejected(): void
    {
        $before = $this->stockOf(8);

        try {
            Order::create(2, [['product_id' => 8, 'quantity' => 9999, 'price' => 1400.0]], 8, null);
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame($before, $this->stockOf(8)); // transaction rolled back
    }
}

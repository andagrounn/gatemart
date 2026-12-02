<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Order;
use App\Models\Product;
use PHPUnit\Framework\TestCase;

final class DashboardStatsTest extends TestCase
{
    public function testRevenueExcludesCancelled(): void
    {
        $expected = (float) Database::conn()->query(
            "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'cancelled'"
        )->fetchColumn();

        $stats = Order::stats();

        $this->assertSame($expected, (float) $stats['revenue']);
    }

    public function testPendingCountMatches(): void
    {
        $expected = (int) Database::conn()->query(
            "SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'confirmed', 'packed', 'out_for_delivery')"
        )->fetchColumn();

        $this->assertSame($expected, (int) Order::stats()['pending_deliveries']);
    }

    public function testTotalOrdersCount(): void
    {
        $expected = (int) Database::conn()->query('SELECT COUNT(*) FROM orders')->fetchColumn();

        $this->assertSame($expected, (int) Order::stats()['total_orders']);
    }

    public function testLowStockThreshold(): void
    {
        $low = Product::lowStock(20);

        $this->assertNotEmpty($low);
        foreach ($low as $product) {
            $this->assertLessThanOrEqual(20, (int) $product['stock_qty']);
            $this->assertSame(1, (int) $product['is_active']);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use RuntimeException;

class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered', 'cancelled'];

    /**
     * Create an order from cart items inside one database transaction:
     * insert the order, snapshot each line's unit price, and decrement
     * stock. Any failure (including insufficient stock) rolls the whole
     * order back.
     *
     * @param array $cartItems rows with product_id, quantity, price
     * @throws RuntimeException when an item exceeds available stock
     */
    public static function create(
        int $userId,
        array $cartItems,
        int $lotId,
        ?string $notes,
        ?string $deliveryDate = null,
        ?string $deliverySlot = null
    ): int {
        if ($cartItems === []) {
            throw new RuntimeException('The cart is empty.');
        }

        $db = self::db();
        $db->beginTransaction();

        try {
            $total = 0.0;
            foreach ($cartItems as $item) {
                $total += round($item['price'] * $item['quantity'], 2);
            }

            $stmt = $db->prepare(
                'INSERT INTO orders (user_id, status, delivery_lot_id, delivery_notes, delivery_date, delivery_slot, total_amount)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, 'pending', $lotId, $notes, $deliveryDate, $deliverySlot, $total]);
            $orderId = (int) $db->lastInsertId();

            $itemStmt = $db->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total)
                 VALUES (?, ?, ?, ?, ?)'
            );
            // Guarded decrement: affects 0 rows when stock is insufficient.
            $stockStmt = $db->prepare(
                'UPDATE products SET stock_qty = stock_qty - ?
                 WHERE id = ? AND stock_qty >= ?'
            );

            foreach ($cartItems as $item) {
                $qty = (int) $item['quantity'];
                $productId = (int) $item['product_id'];

                $stockStmt->execute([$qty, $productId, $qty]);
                if ($stockStmt->rowCount() === 0) {
                    throw new RuntimeException('Not enough stock for one of the items.');
                }

                $itemStmt->execute([
                    $orderId,
                    $productId,
                    $qty,
                    $item['price'],
                    round($item['price'] * $qty, 2),
                ]);
            }

            $db->commit();

            return $orderId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e instanceof RuntimeException
                ? $e
                : new RuntimeException('The order could not be saved.', 0, $e);
        }
    }

    /** One order with its items. No ownership filter - admin use. */
    public static function find(int $id): ?array
    {
        $order = self::fetchOne(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email,
                    dl.phase AS delivery_phase, dl.lot_number AS delivery_lot_number
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN lots dl ON dl.id = o.delivery_lot_id
             WHERE o.id = ?',
            [$id]
        );

        if ($order === null) {
            return null;
        }

        $order['items'] = self::fetchAll(
            'SELECT oi.*, p.name AS product_name
             FROM order_items oi JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id',
            [$id]
        );

        return $order;
    }

    /**
     * One order with items, ONLY if it belongs to the given user.
     * This is the ownership rule: residents can never load another
     * resident's order, whatever id they type in the URL.
     */
    public static function findForUser(int $id, int $userId): ?array
    {
        $order = self::find($id);

        if ($order === null || (int) $order['user_id'] !== $userId) {
            return null;
        }

        return $order;
    }

    public static function forUser(int $userId): array
    {
        return self::fetchAll(
            'SELECT o.*, dl.phase AS delivery_phase, dl.lot_number AS delivery_lot_number,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
             FROM orders o JOIN lots dl ON dl.id = o.delivery_lot_id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC',
            [$userId]
        );
    }

    /**
     * One delivery run's orders grouped by community phase - the staff
     * manifest for a (date, slot) pair. Cancelled orders excluded.
     *
     * @return array{phases: array<int, array>, total: int}
     */
    public static function runClusters(string $date, string $slot): array
    {
        $orders = self::fetchAll(
            "SELECT o.*, u.name AS customer_name,
                    dl.phase AS delivery_phase, dl.lot_number AS delivery_lot_number,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN lots dl ON dl.id = o.delivery_lot_id
             WHERE o.delivery_date = ? AND o.delivery_slot = ? AND o.status <> 'cancelled'
             ORDER BY dl.phase, dl.lot_number",
            [$date, $slot]
        );

        $phases = [];
        foreach ($orders as $order) {
            $phases[(int) $order['delivery_phase']][] = $order;
        }
        ksort($phases);

        return ['phases' => $phases, 'total' => count($orders)];
    }

    /**
     * Per-slot, per-phase order counts for one date - the Delivery
     * Board's data. Counts only; no private details. Cancelled and
     * unscheduled (NULL slot) orders excluded.
     *
     * @return array<string, array{total: int, phases: array<int, int>}>
     */
    public static function boardCounts(string $date): array
    {
        $rows = self::fetchAll(
            "SELECT o.delivery_slot, dl.phase AS delivery_phase
             FROM orders o JOIN lots dl ON dl.id = o.delivery_lot_id
             WHERE o.delivery_date = ? AND o.delivery_slot IS NOT NULL AND o.status <> 'cancelled'",
            [$date]
        );

        $counts = [];
        foreach (\App\Core\DeliveryRuns::SLOTS as $slot) {
            $counts[$slot] = ['total' => 0, 'phases' => []];
        }

        foreach ($rows as $row) {
            $slot = $row['delivery_slot'];
            $phase = (int) $row['delivery_phase'];
            $counts[$slot]['total']++;
            $counts[$slot]['phases'][$phase] = ($counts[$slot]['phases'][$phase] ?? 0) + 1;
        }

        foreach ($counts as &$slotCounts) {
            ksort($slotCounts['phases']);
        }

        return $counts;
    }

    /** Dashboard aggregates. Revenue excludes cancelled orders. */
    public static function stats(): array
    {
        $row = self::fetchOne(
            "SELECT COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_amount END), 0) AS revenue,
                    SUM(CASE WHEN status IN ('pending', 'confirmed', 'packed', 'out_for_delivery')
                        THEN 1 ELSE 0 END) AS pending_deliveries
             FROM orders"
        );

        return [
            'total_orders'       => (int) ($row['total_orders'] ?? 0),
            'revenue'            => (float) ($row['revenue'] ?? 0),
            'pending_deliveries' => (int) ($row['pending_deliveries'] ?? 0),
        ];
    }

    /**
     * Admin: move an order through the fulfilment pipeline.
     * Cancelling through here restores stock exactly like a resident
     * cancellation - the guarded WHERE keeps it idempotent so stock can
     * never be restored twice.
     */
    public static function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Unknown order status.');
        }

        if ($status !== 'cancelled') {
            self::execute('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);

            return;
        }

        $db = self::db();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status <> 'cancelled'"
            );
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                $restore = $db->prepare(
                    'UPDATE products p
                     JOIN order_items oi ON oi.product_id = p.id
                     SET p.stock_qty = p.stock_qty + oi.quantity
                     WHERE oi.order_id = ?'
                );
                $restore->execute([$id]);
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Cancel a pending order and restore its stock, atomically.
     * Only pending orders can be cancelled - once packing starts the
     * resident needs to contact the store.
     */
    public static function cancel(int $id): void
    {
        $db = self::db();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending'"
            );
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Only pending orders can be cancelled.');
            }

            $restore = $db->prepare(
                'UPDATE products p
                 JOIN order_items oi ON oi.product_id = p.id
                 SET p.stock_qty = p.stock_qty + oi.quantity
                 WHERE oi.order_id = ?'
            );
            $restore->execute([$id]);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function all(array $filters = []): array
    {
        $where = '1=1';
        $params = [];

        if (isset($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where = 'o.status = ?';
            $params[] = $filters['status'];
        }

        return self::fetchAll(
            "SELECT o.*, u.name AS customer_name,
                    dl.phase AS delivery_phase, dl.lot_number AS delivery_lot_number,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN lots dl ON dl.id = o.delivery_lot_id
             WHERE {$where}
             ORDER BY o.created_at DESC",
            $params
        );
    }
}

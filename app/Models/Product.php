<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Product extends Model
{
    /**
     * Paginated, filtered catalog query.
     *
     * $filters may contain: q (keyword), category_id, min_price, max_price.
     * The WHERE clause is built only from fixed SQL fragments with bound
     * placeholders - filter values never enter the SQL string.
     *
     * @return array{items: array, total: int}
     */
    public static function paginate(array $filters, int $page, int $perPage): array
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (isset($filters['q'])) {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
        }

        if (isset($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }

        if (isset($filters['min_price'])) {
            $where[] = 'p.price >= ?';
            $params[] = (float) $filters['min_price'];
        }

        if (isset($filters['max_price'])) {
            $where[] = 'p.price <= ?';
            $params[] = (float) $filters['max_price'];
        }

        $whereSql = implode(' AND ', $where);

        $total = (int) (self::fetchOne(
            "SELECT COUNT(*) AS n FROM products p WHERE {$whereSql}",
            $params
        )['n'] ?? 0);

        $offset = max(0, ($page - 1) * $perPage);

        $items = self::fetchAll(
            "SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE {$whereSql}
             ORDER BY p.name
             LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return ['items' => $items, 'total' => $total];
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$id]
        );
    }

    /** All products for the admin list, including inactive ones. */
    public static function allForAdmin(): array
    {
        return self::fetchAll(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             ORDER BY p.is_active DESC, p.name'
        );
    }

    public static function create(array $data): int
    {
        self::execute(
            'INSERT INTO products (category_id, name, description, price, stock_qty, image_filename)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                (int) $data['category_id'],
                $data['name'],
                $data['description'] ?? '',
                $data['price'],
                (int) $data['stock_qty'],
                $data['image_filename'] ?? null,
            ]
        );

        return (int) self::db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        self::execute(
            'UPDATE products
             SET category_id = ?, name = ?, description = ?, price = ?, stock_qty = ?,
                 image_filename = COALESCE(?, image_filename)
             WHERE id = ?',
            [
                (int) $data['category_id'],
                $data['name'],
                $data['description'] ?? '',
                $data['price'],
                (int) $data['stock_qty'],
                $data['image_filename'] ?? null,
                $id,
            ]
        );
    }

    /** Soft delete: hide from the catalog but keep order history intact. */
    public static function softDelete(int $id): void
    {
        self::execute('UPDATE products SET is_active = 0 WHERE id = ?', [$id]);
    }

    public static function restore(int $id): void
    {
        self::execute('UPDATE products SET is_active = 1 WHERE id = ?', [$id]);
    }

    /** A hand-picked set of active products for the home page. */
    public static function featured(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $rows = self::fetchAll(
            "SELECT p.*, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.id IN ({$placeholders})",
            array_map('intval', $ids)
        );

        // Keep the curated order.
        usort($rows, static fn (array $a, array $b): int =>
            array_search((int) $a['id'], $ids, true) <=> array_search((int) $b['id'], $ids, true));

        return $rows;
    }

    /** Active products at or below the given stock threshold. */
    public static function lowStock(int $threshold): array
    {
        return self::fetchAll(
            'SELECT p.*, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.stock_qty <= ?
             ORDER BY p.stock_qty, p.name',
            [$threshold]
        );
    }
}

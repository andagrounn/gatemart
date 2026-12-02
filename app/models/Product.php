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
}

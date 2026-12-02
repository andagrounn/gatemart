<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Product;

/**
 * Session-backed shopping cart.
 *
 * The session stores only product id => quantity. Prices always come
 * fresh from the products table, so a stale tab can never check out at
 * an old price.
 */
class Cart
{
    private static function lines(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    public static function add(int $productId, int $qty): void
    {
        if ($qty < 1) {
            return;
        }

        $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + $qty;
    }

    public static function update(int $productId, int $qty): void
    {
        if ($qty <= 0) {
            self::remove($productId);

            return;
        }

        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = $qty;
        }
    }

    public static function remove(int $productId): void
    {
        unset($_SESSION['cart'][$productId]);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart']);
    }

    /** Total number of units in the cart. */
    public static function count(): int
    {
        return array_sum(self::lines());
    }

    /** Cart lines joined with live product data. */
    public static function items(): array
    {
        $items = [];

        foreach (self::lines() as $productId => $qty) {
            $product = Product::find((int) $productId);

            if ($product === null || (int) $product['is_active'] !== 1) {
                self::remove((int) $productId); // product was removed from catalog
                continue;
            }

            $items[] = [
                'product_id' => (int) $product['id'],
                'name'       => $product['name'],
                'price'      => (float) $product['price'],
                'stock_qty'  => (int) $product['stock_qty'],
                'image'      => $product['image_filename'],
                'quantity'   => (int) $qty,
                'line_total' => round((float) $product['price'] * $qty, 2),
            ];
        }

        return $items;
    }

    public static function total(): float
    {
        return round(array_sum(array_column(self::items(), 'line_total')), 2);
    }
}

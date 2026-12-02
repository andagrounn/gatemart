<?php

declare(strict_types=1);

use App\Models\Product;
use PHPUnit\Framework\TestCase;

final class ProductCrudTest extends TestCase
{
    private static int $productId;

    public function testCreateInsertsProduct(): void
    {
        self::$productId = Product::create([
            'category_id' => 5,
            'name'        => 'Test Corned Beef (340 g)',
            'description' => 'Created by the test suite.',
            'price'       => 650.00,
            'stock_qty'   => 12,
        ]);

        $product = Product::find(self::$productId);

        $this->assertNotNull($product);
        $this->assertSame('Test Corned Beef (340 g)', $product['name']);
        $this->assertSame(1, (int) $product['is_active']);
    }

    public function testUpdateChangesFields(): void
    {
        Product::update(self::$productId, [
            'category_id' => 5,
            'name'        => 'Test Corned Beef (340 g)',
            'description' => 'Updated by the test suite.',
            'price'       => 700.00,
            'stock_qty'   => 10,
        ]);

        $product = Product::find(self::$productId);

        $this->assertSame(700.0, (float) $product['price']);
        $this->assertSame('Updated by the test suite.', $product['description']);
    }

    public function testSoftDeleteHidesFromCatalog(): void
    {
        Product::softDelete(self::$productId);

        $product = Product::find(self::$productId);
        $this->assertSame(0, (int) $product['is_active']);

        $listed = Product::paginate(['q' => 'Test Corned Beef'], 1, 10);
        $this->assertSame(0, $listed['total']);
    }
}

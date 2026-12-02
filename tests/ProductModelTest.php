<?php

declare(strict_types=1);

use App\Models\Product;
use PHPUnit\Framework\TestCase;

final class ProductModelTest extends TestCase
{
    public function testPaginateReturnsActiveOnly(): void
    {
        $result = Product::paginate([], 1, 100);

        $this->assertGreaterThanOrEqual(25, $result['total']);
        foreach ($result['items'] as $item) {
            $this->assertSame(1, (int) $item['is_active']);
        }
    }

    public function testFilterByKeyword(): void
    {
        $result = Product::paginate(['q' => 'bread'], 1, 100);

        $this->assertGreaterThanOrEqual(1, $result['total']);
        foreach ($result['items'] as $item) {
            $this->assertStringContainsStringIgnoringCase('bread', $item['name'] . ' ' . $item['description']);
        }
    }

    public function testFilterByCategory(): void
    {
        $result = Product::paginate(['category_id' => 4], 1, 100); // Bakery

        $this->assertGreaterThanOrEqual(3, $result['total']);
        foreach ($result['items'] as $item) {
            $this->assertSame(4, (int) $item['category_id']);
        }
    }

    public function testFilterByPriceRange(): void
    {
        $result = Product::paginate(['min_price' => 300, 'max_price' => 500], 1, 100);

        $this->assertGreaterThanOrEqual(1, $result['total']);
        foreach ($result['items'] as $item) {
            $this->assertGreaterThanOrEqual(300.0, (float) $item['price']);
            $this->assertLessThanOrEqual(500.0, (float) $item['price']);
        }
    }

    public function testPaginationLimitsPageSize(): void
    {
        $result = Product::paginate([], 1, 10);

        $this->assertCount(10, $result['items']);
        $this->assertGreaterThan(10, $result['total']);
    }

    public function testFindReturnsNullForMissingProduct(): void
    {
        $this->assertNull(Product::find(999999));
    }
}

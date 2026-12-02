<?php

declare(strict_types=1);

use App\Core\Cart;
use PHPUnit\Framework\TestCase;

/**
 * Uses seeded demo products:
 *   #1 Bananas (1 lb)  @ 120.00
 *   #9 Whole Milk (1L) @ 380.00
 */
final class CartTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testAddAccumulatesQuantity(): void
    {
        Cart::add(1, 2);
        Cart::add(1, 3);

        $this->assertSame(5, Cart::count());
    }

    public function testTotalSumsLineItems(): void
    {
        Cart::add(1, 2);  // 240.00
        Cart::add(9, 1);  // 380.00

        $this->assertSame(620.0, Cart::total());
    }

    public function testItemsJoinProductData(): void
    {
        Cart::add(9, 2);

        $items = Cart::items();

        $this->assertCount(1, $items);
        $this->assertSame('Whole Milk (1 L)', $items[0]['name']);
        $this->assertSame(2, $items[0]['quantity']);
        $this->assertSame(760.0, $items[0]['line_total']);
    }

    public function testRemoveDeletesLine(): void
    {
        Cart::add(1, 2);
        Cart::add(9, 1);
        Cart::remove(1);

        $this->assertSame(1, Cart::count());
        $this->assertSame(380.0, Cart::total());
    }

    public function testUpdateToZeroRemoves(): void
    {
        Cart::add(1, 2);
        Cart::update(1, 0);

        $this->assertSame(0, Cart::count());
        $this->assertSame([], Cart::items());
    }

    public function testClearEmptiesCart(): void
    {
        Cart::add(1, 2);
        Cart::clear();

        $this->assertSame(0, Cart::count());
    }
}

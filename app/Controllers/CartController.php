<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Cart;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Product;

/**
 * Cart actions. All mutations are CSRF-protected POSTs; the Fetch
 * frontend receives JSON, normal form posts get a redirect.
 */
class CartController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $this->render('cart/index', [
            'title' => 'Your cart',
            'items' => Cart::items(),
            'total' => Cart::total(),
        ]);
    }

    public function add(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();

        $productId = (int) filter_var($_POST['product_id'] ?? 0, FILTER_VALIDATE_INT);
        $qty = (int) filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);

        $product = $productId > 0 ? Product::find($productId) : null;

        if ($product === null || (int) $product['is_active'] !== 1) {
            $this->respond(false, 'That product is not available.');
        }

        $inCart = (int) (($_SESSION['cart'][$productId] ?? 0));
        if ($qty < 1 || $inCart + $qty > (int) $product['stock_qty']) {
            $this->respond(false, 'Not enough stock for that quantity.');
        }

        Cart::add($productId, $qty);
        $this->respond(true, e($product['name']) . ' added to your cart.');
    }

    public function update(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();

        $productId = (int) filter_var($_POST['product_id'] ?? 0, FILTER_VALIDATE_INT);
        $qty = (int) filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT);

        $product = $productId > 0 ? Product::find($productId) : null;
        if ($product !== null && $qty > (int) $product['stock_qty']) {
            $this->respond(false, 'Only ' . (int) $product['stock_qty'] . ' in stock.');
        }

        Cart::update($productId, max(0, $qty));
        $this->respond(true, 'Cart updated.');
    }

    public function remove(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();

        Cart::remove((int) filter_var($_POST['product_id'] ?? 0, FILTER_VALIDATE_INT));
        $this->respond(true, 'Item removed.');
    }

    /** JSON for Fetch requests, redirect + flash for normal posts. */
    private function respond(bool $ok, string $message): never
    {
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

        if ($wantsJson) {
            $this->json([
                'ok'      => $ok,
                'message' => $message,
                'count'   => Cart::count(),
                'total'   => Cart::total(),
            ], $ok ? 200 : 422);
        }

        flash($ok ? 'success' : 'error', strip_tags($message));
        redirect($ok ? '/cart' : ($_SERVER['HTTP_REFERER'] ? parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH) ?? '/products' : '/products'));
    }
}

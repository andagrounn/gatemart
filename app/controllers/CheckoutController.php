<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Cart;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Core\Validator;
use App\Models\Order;

class CheckoutController extends Controller
{
    public function show(): void
    {
        Auth::requireLogin();

        if (Cart::items() === []) {
            flash('warning', 'Your cart is empty — add something first.');
            redirect('/products');
        }

        $this->render('checkout/index', [
            'title'  => 'Checkout',
            'items'  => Cart::items(),
            'total'  => Cart::total(),
            'unit'   => Auth::user()['unit_number'] ?? '',
            'errors' => [],
        ]);
    }

    public function place(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();

        $items = Cart::items();
        if ($items === []) {
            flash('warning', 'Your cart is empty.');
            redirect('/products');
        }

        $errors = Validator::check($_POST, [
            'delivery_unit'  => ['required', 'max:20'],
            'delivery_notes' => ['max:255'],
        ]);

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('checkout/index', [
                'title'  => 'Checkout',
                'items'  => $items,
                'total'  => Cart::total(),
                'unit'   => $_POST['delivery_unit'] ?? '',
                'errors' => $errors,
            ]);

            return;
        }

        $cartItems = array_map(static fn (array $i): array => [
            'product_id' => $i['product_id'],
            'quantity'   => $i['quantity'],
            'price'      => $i['price'],
        ], $items);

        try {
            $orderId = Order::create(
                Auth::id(),
                $cartItems,
                trim((string) $_POST['delivery_unit']),
                trim((string) ($_POST['delivery_notes'] ?? '')) ?: null
            );
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/cart');
        }

        // Required notification 2: order confirmation email. A mail
        // failure must never undo a successfully saved order.
        $this->sendConfirmationEmail($orderId);

        Cart::clear();
        redirect('/orders/' . $orderId . '/placed');
    }

    public function placed(string $id): void
    {
        Auth::requireLogin();

        $order = Order::findForUser((int) $id, Auth::id());
        if ($order === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Order not found']);

            return;
        }

        $this->render('checkout/success', [
            'title' => 'Order placed',
            'order' => $order,
        ]);
    }

    private function sendConfirmationEmail(int $orderId): void
    {
        $order = Order::find($orderId);
        if ($order === null) {
            return;
        }

        $rows = '';
        foreach ($order['items'] as $item) {
            $rows .= '<tr><td>' . e($item['product_name']) . '</td>'
                . '<td align="center">' . (int) $item['quantity'] . '</td>'
                . '<td align="right">$' . number_format((float) $item['line_total'], 2) . '</td></tr>';
        }

        $sent = Mailer::send(
            $order['customer_email'],
            'GateMart order #' . $orderId . ' confirmed',
            '<h2>Thanks for your order, ' . e($order['customer_name']) . '!</h2>'
            . '<p>Order <strong>#' . $orderId . '</strong> is confirmed and will be delivered to unit '
            . '<strong>' . e($order['delivery_unit']) . '</strong>.</p>'
            . '<table border="0" cellpadding="6" style="border-collapse:collapse">'
            . '<tr><th align="left">Item</th><th>Qty</th><th align="right">Total</th></tr>'
            . $rows
            . '<tr><td colspan="2"><strong>Total</strong></td><td align="right"><strong>$'
            . number_format((float) $order['total_amount'], 2) . '</strong></td></tr>'
            . '</table>'
        );

        if (!$sent) {
            // Order stands; just let the user know the email didn't go out.
            flash('warning', 'Your order was placed, but the confirmation email could not be sent.');
        }
    }
}

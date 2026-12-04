<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Cart;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\DeliveryRuns;
use App\Core\Mailer;
use App\Core\Validator;
use App\Models\Order;

class CheckoutController extends Controller
{
    public function show(): void
    {
        Auth::requireLogin();

        if (!$this->requireLot()) {
            return;
        }

        if (Cart::items() === []) {
            flash('warning', 'Your cart is empty — add something first.');
            redirect('/products');
        }

        $this->render('checkout/index', $this->viewData([]));
    }

    /** A resident needs a lot to receive a delivery; admins/lot-less cannot order. */
    private function requireLot(): bool
    {
        if (empty(Auth::user()['lot_id'])) {
            flash('warning', 'Only residents with a registered lot can place orders.');
            redirect('/products');

            return false;
        }

        return true;
    }

    /** Shared view data: cart summary + live run cards. */
    private function viewData(array $errors): array
    {
        $now = new \DateTimeImmutable('now');
        $openRuns = DeliveryRuns::openRuns($now);
        $user = Auth::user();

        return [
            'title'       => 'Checkout',
            'items'       => Cart::items(),
            'total'       => Cart::total(),
            'lotLabel'    => lot_label((int) $user['lot_phase'], (int) $user['lot_number']),
            'errors'      => $errors,
            'openRuns'    => $openRuns,
            'now'         => $now,
            'boardCounts' => Order::boardCounts($openRuns[0]['date']),
            'viewerPhase' => (int) $user['lot_phase'],
        ];
    }

    public function place(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();

        if (!$this->requireLot()) {
            return;
        }

        $items = Cart::items();
        if ($items === []) {
            flash('warning', 'Your cart is empty.');
            redirect('/products');
        }

        $errors = Validator::check($_POST, [
            'delivery_notes' => ['max:255'],
        ]);

        // The chosen run must be one of the currently open runs - a slot
        // that closed mid-checkout (or a forged value) is rejected here.
        $now = new \DateTimeImmutable('now');
        $chosenDate = (string) ($_POST['delivery_date'] ?? '');
        $chosenSlot = (string) ($_POST['delivery_slot'] ?? '');
        $isOpenRun = false;
        foreach (DeliveryRuns::openRuns($now) as $run) {
            if ($run['date'] === $chosenDate && $run['slot'] === $chosenSlot) {
                $isOpenRun = true;
                break;
            }
        }
        if (!$isOpenRun) {
            $errors['delivery_slot'] = 'That delivery run just closed — please pick another run.';
        }

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('checkout/index', $this->viewData($errors));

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
                (int) Auth::user()['lot_id'],
                trim((string) ($_POST['delivery_notes'] ?? '')) ?: null,
                $chosenDate,
                $chosenSlot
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
            . '<p>Order <strong>#' . $orderId . '</strong> is confirmed and will be delivered to '
            . '<strong>' . e(lot_label((int) $order['delivery_phase'], (int) $order['delivery_lot_number'])) . '</strong>.</p>'
            . (!empty($order['delivery_slot'])
                ? '<p>Delivery run: <strong>'
                    . e((new \DateTimeImmutable($order['delivery_date']))->format('D, M j')) . ' at '
                    . e(DeliveryRuns::slotLabel($order['delivery_slot'])) . '</strong> — your order rides with the '
                    . e(DeliveryRuns::phaseLabel((int) $order['delivery_phase'])) . ' cluster.</p>'
                : '')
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

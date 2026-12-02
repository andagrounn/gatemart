<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Order;

/**
 * Resident order history. Every lookup goes through findForUser, so a
 * resident can never read or cancel another resident's order no matter
 * what id they put in the URL.
 */
class OrderController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $this->render('orders/index', [
            'title'  => 'My orders',
            'orders' => Order::forUser(Auth::id()),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $order = Order::findForUser((int) $id, Auth::id());

        if ($order === null) {
            http_response_code(403);
            $this->render('errors/403', ['title' => 'Not your order']);

            return;
        }

        $this->render('orders/show', [
            'title' => 'Order #' . (int) $order['id'],
            'order' => $order,
        ]);
    }

    public function cancel(string $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();

        $order = Order::findForUser((int) $id, Auth::id());

        if ($order === null) {
            http_response_code(403);
            $this->render('errors/403', ['title' => 'Not your order']);

            return;
        }

        try {
            Order::cancel((int) $id);
            flash('success', 'Order #' . (int) $id . ' cancelled. Any items have been returned to stock.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        redirect('/orders/' . (int) $id);
    }
}

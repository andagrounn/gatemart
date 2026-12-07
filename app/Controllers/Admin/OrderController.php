<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Models\Order;

/** Admin order management: see everything, advance statuses. */
class OrderController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $status = $_GET['status'] ?? null;
        $filters = is_string($status) && in_array($status, Order::STATUSES, true)
            ? ['status' => $status]
            : [];

        $this->render('admin/orders/index', [
            'title'   => 'Manage orders',
            'orders'  => Order::all($filters),
            'current' => $filters['status'] ?? '',
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireAdmin();

        $order = Order::find((int) $id);

        if ($order === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Order not found']);

            return;
        }

        $this->render('admin/orders/show', [
            'title' => 'Order #' . (int) $order['id'],
            'order' => $order,
        ]);
    }

    public function updateStatus(string $id): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $order = Order::find((int) $id);
        if ($order === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Order not found']);

            return;
        }

        try {
            $status = (string) ($_POST['status'] ?? '');
            Order::updateStatus((int) $id, $status);

            // Keep the resident in the loop as their delivery progresses.
            Mailer::send(
                $order['customer_email'],
                'GateMart order #' . (int) $id . ' update',
                '<p>Hi ' . e($order['customer_name']) . ',</p>'
                . '<p>Your order <strong>#' . (int) $id . '</strong> is now '
                . '<strong>' . e(str_replace('_', ' ', $status)) . '</strong>.</p>'
            );

            flash('success', 'Order #' . (int) $id . ' moved to "' . str_replace('_', ' ', $status) . '".');
        } catch (\InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }

        redirect('/admin/orders/' . (int) $id);
    }
}

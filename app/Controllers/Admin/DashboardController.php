<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Order;
use App\Models\Product;

/** Bonus enhancement: at-a-glance store statistics for the admin. */
class DashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 10;

    public function index(): void
    {
        Auth::requireAdmin();

        $this->render('admin/dashboard', [
            'title'    => 'Dashboard',
            'stats'    => Order::stats(),
            'lowStock' => Product::lowStock(self::LOW_STOCK_THRESHOLD),
            'recent'   => array_slice(Order::all(), 0, 5),
        ]);
    }
}

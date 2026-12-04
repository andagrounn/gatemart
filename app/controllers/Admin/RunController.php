<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DeliveryRuns;
use App\Models\Order;

/**
 * Run manifest: the staff delivery sheet for one run, orders grouped
 * by phase so a single trip serves each cluster.
 */
class RunController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $now = new \DateTimeImmutable('now');
        $next = DeliveryRuns::nextOpenRun($now);

        $date = (string) ($_GET['date'] ?? $next['date']);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = $next['date'];
        }

        $slot = (string) ($_GET['slot'] ?? $next['slot']);
        if (!in_array($slot, DeliveryRuns::SLOTS, true)) {
            $slot = $next['slot'];
        }

        $this->render('admin/runs/index', [
            'title'    => 'Run manifest',
            'date'     => $date,
            'slot'     => $slot,
            'clusters' => Order::runClusters($date, $slot),
            'isOpen'   => DeliveryRuns::isOpen($date, $slot, $now),
        ]);
    }
}

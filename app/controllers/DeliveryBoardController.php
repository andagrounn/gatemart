<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DeliveryRuns;
use App\Models\Order;

/**
 * The Delivery Board: today's (or, after the final cutoff, tomorrow's)
 * three runs with live block-cluster counts. Counts only - no names,
 * no unit numbers.
 */
class DeliveryBoardController extends Controller
{
    private const PARTY_THRESHOLD = 3;

    public function index(): void
    {
        Auth::requireLogin();

        $this->render('delivery-board/index', $this->boardData() + ['title' => 'Delivery Board']);
    }

    public function api(): void
    {
        Auth::requireLogin();

        $this->json($this->boardData());
    }

    private function boardData(): array
    {
        $now = new \DateTimeImmutable('now');
        $openRuns = DeliveryRuns::openRuns($now);
        $date = $openRuns[0]['date'];
        $counts = Order::boardCounts($date);
        $openSlots = array_column($openRuns, 'closes_at', 'slot');

        $runs = [];
        foreach (DeliveryRuns::SLOTS as $slot) {
            $phases = [];
            foreach ($counts[$slot]['phases'] as $phase => $count) {
                $phases[] = [
                    'phase' => $phase,
                    'count' => $count,
                    'party' => $count >= self::PARTY_THRESHOLD,
                ];
            }

            $isOpen = isset($openSlots[$slot]);
            $runs[] = [
                'slot'              => $slot,
                'label'             => DeliveryRuns::slotLabel($slot),
                'open'              => $isOpen,
                'closes_in_minutes' => $isOpen
                    ? DeliveryRuns::minutesUntilCutoff(['closes_at' => $openSlots[$slot]], $now)
                    : 0,
                'total'             => $counts[$slot]['total'],
                'phases'            => $phases,
            ];
        }

        $next = $openRuns[0];
        $user = Auth::user();

        return [
            'date'                => $date,
            'is_today'            => $date === $now->format('Y-m-d'),
            'runs'                => $runs,
            'viewer_phase'        => isset($user['lot_phase']) ? (int) $user['lot_phase'] : null,
            'next_slot_label'     => DeliveryRuns::slotLabel($next['slot']),
            'next_cutoff_minutes' => DeliveryRuns::minutesUntilCutoff($next, $now),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/**
 * Delivery run rules - the clustering algorithm's time side.
 *
 * Three fixed runs a day (11:00, 15:00, 18:00). A run closes to new
 * orders 60 minutes before its time; once the final cutoff passes, the
 * open set becomes tomorrow's three runs. Orders cluster inside a run
 * by the community phase of the delivery lot (Phase 1 Lot 9 -> Phase 1).
 *
 * Every method takes "now" as an argument so the rules are pure and
 * unit-testable at any frozen moment.
 */
class DeliveryRuns
{
    public const SLOTS = ['11:00', '15:00', '18:00'];
    public const CUTOFF_MINUTES = 60;

    /** A phase cluster is a "party" at this many orders on one run. */
    public const PARTY_THRESHOLD = 5;

    private const LABELS = ['11:00' => '11:00 am', '15:00' => '3:00 pm', '18:00' => '6:00 pm'];

    /** The runs currently open for checkout, earliest first. */
    public static function openRuns(DateTimeImmutable $now): array
    {
        $today = self::runsForDate($now->format('Y-m-d'), $now);

        if ($today !== []) {
            return $today;
        }

        // Final cutoff has passed: offer tomorrow's runs.
        $tomorrow = $now->modify('+1 day')->format('Y-m-d');

        return self::runsForDate($tomorrow, $now);
    }

    public static function isOpen(string $date, string $slot, DateTimeImmutable $now): bool
    {
        if (!in_array($slot, self::SLOTS, true)) {
            return false;
        }

        return $now < self::cutoffAt($date, $slot, $now->getTimezone());
    }

    public static function nextOpenRun(DateTimeImmutable $now): array
    {
        return self::openRuns($now)[0];
    }

    /** Whole minutes from now until the run's cutoff (never negative). */
    public static function minutesUntilCutoff(array $run, DateTimeImmutable $now): int
    {
        $seconds = $run['closes_at']->getTimestamp() - $now->getTimestamp();

        return max(0, intdiv($seconds, 60));
    }

    /** Label for a delivery cluster, which is a community phase: "Phase 1". */
    public static function phaseLabel(int $phase): string
    {
        return "Phase {$phase}";
    }

    /** Does this order count make the phase cluster a "party"? */
    public static function isParty(int $count): bool
    {
        return $count >= self::PARTY_THRESHOLD;
    }

    public static function slotLabel(string $slot): string
    {
        return self::LABELS[$slot] ?? $slot;
    }

    /** @return array<int, array{date: string, slot: string, closes_at: DateTimeImmutable}> */
    private static function runsForDate(string $date, DateTimeImmutable $now): array
    {
        $runs = [];

        foreach (self::SLOTS as $slot) {
            $closesAt = self::cutoffAt($date, $slot, $now->getTimezone());

            if ($now < $closesAt) {
                $runs[] = ['date' => $date, 'slot' => $slot, 'closes_at' => $closesAt];
            }
        }

        return $runs;
    }

    private static function cutoffAt(string $date, string $slot, \DateTimeZone $tz): DateTimeImmutable
    {
        return (new DateTimeImmutable("{$date} {$slot}", $tz))
            ->modify('-' . self::CUTOFF_MINUTES . ' minutes');
    }
}

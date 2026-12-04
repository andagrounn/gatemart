<?php

declare(strict_types=1);

use App\Core\DeliveryRuns;
use PHPUnit\Framework\TestCase;

final class DeliveryRunsTest extends TestCase
{
    private function at(string $time, string $day = '2026-12-03'): \DateTimeImmutable
    {
        return new \DateTimeImmutable("{$day} {$time}", new \DateTimeZone('America/Jamaica'));
    }

    public function testMorningOffersAllThreeToday(): void
    {
        $runs = DeliveryRuns::openRuns($this->at('09:00'));

        $this->assertCount(3, $runs);
        $this->assertSame(['11:00', '15:00', '18:00'], array_column($runs, 'slot'));
        $this->assertSame(['2026-12-03', '2026-12-03', '2026-12-03'], array_column($runs, 'date'));
    }

    public function testElevenFifteenOffersAfternoonOnly(): void
    {
        $runs = DeliveryRuns::openRuns($this->at('11:15'));

        $this->assertSame(['15:00', '18:00'], array_column($runs, 'slot'));
    }

    public function testExactlyAtCutoffIsClosed(): void
    {
        // Cutoff is 60 min before: at 10:00:00 sharp the 11:00 run is closed.
        $this->assertFalse(DeliveryRuns::isOpen('2026-12-03', '11:00', $this->at('10:00:00')));
        $this->assertTrue(DeliveryRuns::isOpen('2026-12-03', '11:00', $this->at('09:59:59')));
    }

    public function testAfterFinalCutoffRollsToTomorrow(): void
    {
        $runs = DeliveryRuns::openRuns($this->at('17:01'));

        $this->assertCount(3, $runs);
        $this->assertSame(['2026-12-04', '2026-12-04', '2026-12-04'], array_column($runs, 'date'));
    }

    public function testNextOpenRunPicksEarliest(): void
    {
        $next = DeliveryRuns::nextOpenRun($this->at('12:30'));

        $this->assertSame('15:00', $next['slot']);
        $this->assertSame('2026-12-03', $next['date']);
    }

    public function testMinutesUntilCutoff(): void
    {
        $next = DeliveryRuns::nextOpenRun($this->at('13:00'));

        // 15:00 run closes at 14:00 -> 60 minutes away.
        $this->assertSame(60, DeliveryRuns::minutesUntilCutoff($next, $this->at('13:00')));
    }

    public function testPhaseLabel(): void
    {
        $this->assertSame('Phase 1', DeliveryRuns::phaseLabel(1));
        $this->assertSame('Phase 3', DeliveryRuns::phaseLabel(3));
    }

    public function testPartyThresholdIsFive(): void
    {
        // Phases are coarse, so a party needs 5+ orders to still mean something.
        $this->assertFalse(DeliveryRuns::isParty(4));
        $this->assertTrue(DeliveryRuns::isParty(5));
    }

    public function testSlotLabels(): void
    {
        $this->assertSame('11:00 am', DeliveryRuns::slotLabel('11:00'));
        $this->assertSame('3:00 pm', DeliveryRuns::slotLabel('15:00'));
        $this->assertSame('6:00 pm', DeliveryRuns::slotLabel('18:00'));
    }
}

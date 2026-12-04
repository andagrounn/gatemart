<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Lot;
use PHPUnit\Framework\TestCase;

/**
 * Seed facts this relies on: lot id 12 = Phase 1 Lot 12 (claimed by
 * keisha), lot id 30 = Phase 2 Lot 15 (unclaimed, active).
 */
final class LotTest extends TestCase
{
    protected function setUp(): void
    {
        // Keep create/inactive fixtures idempotent.
        Database::conn()->exec('DELETE FROM lots WHERE phase = 9');
    }

    public function testAvailableExcludesClaimedAndInactive(): void
    {
        // An inactive lot must never be offered.
        $inactiveId = Lot::create(9, 1);
        Database::conn()->prepare('UPDATE lots SET is_active = 0 WHERE id = ?')->execute([$inactiveId]);

        $ids = array_column(Lot::available(), 'id');

        $this->assertNotContains($inactiveId, $ids);     // inactive excluded
        $this->assertNotContains(12, $ids);              // claimed excluded
        $this->assertContains(30, $ids);                 // unclaimed+active included
    }

    public function testIsClaimableFalseForTakenLot(): void
    {
        $this->assertFalse(Lot::isClaimable(12));         // claimed
        $this->assertFalse(Lot::isClaimable(999999));     // unknown
        $this->assertTrue(Lot::isClaimable(30));          // unclaimed + active
    }

    public function testCreateAddsLot(): void
    {
        $id = Lot::create(9, 42);

        $lot = Lot::find($id);
        $this->assertSame(9, (int) $lot['phase']);
        $this->assertSame(42, (int) $lot['lot_number']);
    }
}

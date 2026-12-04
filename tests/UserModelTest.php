<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\User;
use PHPUnit\Framework\TestCase;

/**
 * Guards the registration race: if two accounts claim the same lot, the
 * UNIQUE(lot_id) constraint must surface as a friendly error, not a raw
 * PDO/SQL exception that becomes a 500.
 */
final class UserModelTest extends TestCase
{
    private const A = 'racetest-a@gatemart.test';
    private const B = 'racetest-b@gatemart.test';

    protected function setUp(): void
    {
        $db = Database::conn();
        $db->prepare('DELETE FROM users WHERE email IN (?, ?)')->execute([self::A, self::B]);
    }

    protected function tearDown(): void
    {
        $db = Database::conn();
        $db->prepare('DELETE FROM users WHERE email IN (?, ?)')->execute([self::A, self::B]);
    }

    public function testDuplicateLotRaisesFriendlyError(): void
    {
        // Lot 30 (Phase 2 Lot 15) is unclaimed in the seed.
        User::create(['name' => 'Racer A', 'email' => self::A, 'password' => 'Secret123!', 'lot_id' => 30]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('just taken');

        // Same lot, different email -> UNIQUE(lot_id) violation.
        User::create(['name' => 'Racer B', 'email' => self::B, 'password' => 'Secret123!', 'lot_id' => 30]);
    }
}

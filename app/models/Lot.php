<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * The community lot registry. A lot is a home ("Phase N Lot M"); a resident
 * account claims exactly one. Registration is gated on claiming a real,
 * unclaimed, active lot.
 */
class Lot extends Model
{
    /** Unclaimed, active lots a new resident may pick, ordered by phase/number. */
    public static function available(): array
    {
        return self::fetchAll(
            'SELECT l.id, l.phase, l.lot_number
             FROM lots l
             LEFT JOIN users u ON u.lot_id = l.id
             WHERE l.is_active = 1 AND u.id IS NULL
             ORDER BY l.phase, l.lot_number'
        );
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne('SELECT * FROM lots WHERE id = ?', [$id]);
    }

    /** True only if the lot exists, is active, and is not already claimed. */
    public static function isClaimable(int $id): bool
    {
        $row = self::fetchOne(
            'SELECT l.id
             FROM lots l
             LEFT JOIN users u ON u.lot_id = l.id
             WHERE l.id = ? AND l.is_active = 1 AND u.id IS NULL',
            [$id]
        );

        return $row !== null;
    }

    public static function create(int $phase, int $lotNumber): int
    {
        self::execute(
            'INSERT INTO lots (phase, lot_number) VALUES (?, ?)',
            [$phase, $lotNumber]
        );

        return (int) self::db()->lastInsertId();
    }

    /** Every lot with its claiming resident (name/email) or null, for admin. */
    public static function all(): array
    {
        return self::fetchAll(
            'SELECT l.*, u.name AS claimed_name, u.email AS claimed_email
             FROM lots l
             LEFT JOIN users u ON u.lot_id = l.id
             ORDER BY l.phase, l.lot_number'
        );
    }

    /** True if a (phase, lot_number) already exists — for duplicate checks. */
    public static function exists(int $phase, int $lotNumber): bool
    {
        return self::fetchOne(
            'SELECT id FROM lots WHERE phase = ? AND lot_number = ?',
            [$phase, $lotNumber]
        ) !== null;
    }
}

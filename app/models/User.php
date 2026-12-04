<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    /** Users are always loaded with their lot's phase/number for display. */
    private const SELECT = 'SELECT u.*, l.phase AS lot_phase, l.lot_number AS lot_number
                            FROM users u LEFT JOIN lots l ON l.id = u.lot_id';

    public static function findByEmail(string $email): ?array
    {
        return self::fetchOne(self::SELECT . ' WHERE u.email = ?', [$email]);
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne(self::SELECT . ' WHERE u.id = ?', [$id]);
    }

    /**
     * Create a resident account. Expects: name, email, password (plain),
     * lot_id, phone. The password is hashed here - plain text never reaches
     * the database.
     */
    public static function create(array $data): int
    {
        try {
            self::execute(
                'INSERT INTO users (name, email, password_hash, role, lot_id, phone)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $data['name'],
                    $data['email'],
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $data['role'] ?? 'resident',
                    $data['lot_id'] ?? null,
                    $data['phone'] ?? null,
                ]
            );
        } catch (\PDOException $e) {
            // A race can slip a duplicate past the pre-checks; the UNIQUE
            // keys on email/lot_id catch it. Surface it as a friendly error.
            if ($e->getCode() === '23000') {
                throw new \RuntimeException('That lot or email was just taken — please try again.');
            }
            throw $e;
        }

        return (int) self::db()->lastInsertId();
    }
}

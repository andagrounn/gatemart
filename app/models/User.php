<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    public static function findByEmail(string $email): ?array
    {
        return self::fetchOne('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /**
     * Create a user account. Expects: name, email, password (plain),
     * unit_number, phone. The password is hashed here - plain text never
     * reaches the database.
     */
    public static function create(array $data): int
    {
        self::execute(
            'INSERT INTO users (name, email, password_hash, role, unit_number, phone)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role'] ?? 'resident',
                $data['unit_number'] ?? null,
                $data['phone'] ?? null,
            ]
        );

        return (int) self::db()->lastInsertId();
    }
}

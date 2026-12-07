<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Base model: every model talks to the database through here,
 * always with prepared statements.
 */
abstract class Model
{
    protected static function db(): PDO
    {
        return Database::conn();
    }

    /** Run a prepared statement and return all rows. */
    protected static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** Run a prepared statement and return the first row or null. */
    protected static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Run a prepared INSERT/UPDATE/DELETE; returns affected row count. */
    protected static function execute(string $sql, array $params = []): int
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }
}

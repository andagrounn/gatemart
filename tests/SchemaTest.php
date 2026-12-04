<?php

declare(strict_types=1);

use App\Core\Database;
use PHPUnit\Framework\TestCase;

final class SchemaTest extends TestCase
{
    public function testCoreTablesExist(): void
    {
        $stmt = Database::conn()->prepare(
            'SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(['users', 'categories', 'products', 'orders', 'order_items', 'lots']);
        $tables = array_column($stmt->fetchAll(), 'TABLE_NAME');
        sort($tables);

        $this->assertSame(
            ['categories', 'lots', 'order_items', 'orders', 'products', 'users'],
            $tables
        );
    }

    public function testAdminSeeded(): void
    {
        $stmt = Database::conn()->prepare(
            "SELECT COUNT(*) AS n FROM users WHERE role = 'admin' AND email = ?"
        );
        $stmt->execute(['admin@gatemart.test']);

        $this->assertSame(1, (int) $stmt->fetch()['n']);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Category extends Model
{
    public static function all(): array
    {
        return self::fetchAll('SELECT * FROM categories ORDER BY name');
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne('SELECT * FROM categories WHERE id = ?', [$id]);
    }
}

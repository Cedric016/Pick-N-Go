<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public static function all(): array
    {
        $sql = '
            SELECT id, name
            FROM categories
            WHERE deleted_at IS NULL
            ORDER BY name ASC
        ';

        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, name
             FROM categories
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();

        return $category === false ? null : $category;
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Product
{
    /**
     * Retourne les produits actifs avec leur catégorie.
     * Cette méthode sert de point de départ au catalogue.
     */
    public static function all(): array
    {
        $sql = "
            SELECT
                p.id,
                p.name,
                p.description,
                p.price,
                p.stock_quantity,
                c.name AS category_name
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE p.deleted_at IS NULL
              AND c.deleted_at IS NULL
            ORDER BY p.created_at DESC, p.id DESC
        ";

        return Database::connection()->query($sql)->fetchAll();
    }
}

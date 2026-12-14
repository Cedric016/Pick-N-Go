<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Product
{
    /** Un produit est en stock bas quand son stock est strictement inférieur à ce seuil. */
    public const LOW_STOCK_THRESHOLD = 10;

    /** Condition SQL « stock bas » (alias p = products), partagée par l'alerte et le catalogue. */
    public const LOW_STOCK_CONDITION = 'p.stock_quantity < ' . self::LOW_STOCK_THRESHOLD;

    /**
     * Retourne les produits actifs avec leur catégorie.
     * Cette méthode sert de point de départ au catalogue.
     * Avec $lowStockOnly, seuls les produits en stock bas sont gardés, du plus petit stock au plus grand.
     */
    public static function all(bool $lowStockOnly = false): array
    {
        $filter = $lowStockOnly ? 'AND ' . self::LOW_STOCK_CONDITION : '';
        $order = $lowStockOnly ? 'p.stock_quantity ASC, p.name ASC' : 'p.created_at DESC, p.id DESC';
        $sql = "
            SELECT
                p.id,
                p.name,
                p.description,
                p.price,
                p.stock_quantity,
                p.image,
                c.name AS category_name
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE p.deleted_at IS NULL
              AND c.deleted_at IS NULL
              {$filter}
            ORDER BY {$order}
        ";

        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT
                p.id,
                p.category_id,
                p.name,
                p.description,
                p.price,
                p.stock_quantity,
                p.image,
                p.created_at,
                p.updated_at,
                c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id
               AND p.deleted_at IS NULL
               AND c.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }

    /**
     * Les produits supprimés logiquement comptent aussi : la contrainte UNIQUE (category_id, name)
     * s'applique à toutes les lignes, un nom ignoré ici provoquerait une erreur 500.
     */
    public static function nameExists(string $name, int $categoryId, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*)
                FROM products
                WHERE name = :name
                  AND category_id = :category_id';
        $parameters = [
            'name' => $name,
            'category_id' => $categoryId,
        ];

        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $parameters['except_id'] = $exceptId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn() > 0;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO products (category_id, name, description, price, stock_quantity)
             VALUES (:category_id, :name, :description, :price, :stock_quantity)'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'price' => $data['price'],
            'stock_quantity' => $data['stock_quantity'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 name = :name,
                 description = :description,
                 price = :price,
                 stock_quantity = :stock_quantity,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );

        return $statement->execute([
            'id' => $id,
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'price' => $data['price'],
            'stock_quantity' => $data['stock_quantity'],
        ]);
    }

    public static function softDelete(int $id): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE products
             SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );

        return $statement->execute(['id' => $id]);
    }

    /** Indique si le produit figure dans au moins une commande. */
    public static function hasOrderLines(int $id): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM order_lines WHERE product_id = :id'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Suppression définitive. La clé étrangère order_lines.product_id (ON DELETE RESTRICT)
     * refuse la suppression d'un produit présent dans une commande : le contrôleur vérifie avant.
     */
    public static function purge(int $id): bool
    {
        $statement = Database::connection()->prepare('DELETE FROM products WHERE id = :id');

        return $statement->execute(['id' => $id]);
    }
}

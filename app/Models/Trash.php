<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Corbeille : clients et produits supprimés logiquement (deleted_at renseigné). */
final class Trash
{
    public const TYPE_CUSTOMER = 'customer';
    public const TYPE_PRODUCT = 'product';

    /** Types acceptés dans l'adresse, avec leur libellé. */
    public const TYPES = [
        self::TYPE_CUSTOMER => 'Client',
        self::TYPE_PRODUCT => 'Produit',
    ];

    /** Tables correspondantes : liste fermée, jamais construite à partir d'une saisie. */
    private const TABLES = [
        self::TYPE_CUSTOMER => 'customers',
        self::TYPE_PRODUCT => 'products',
    ];

    /** Éléments supprimés, présentés avec les mêmes colonnes quel que soit leur type. */
    private const ITEMS = "
        SELECT 'customer' AS type, c.id, c.first_name || ' ' || c.last_name AS label,
               COALESCE(c.email, '') AS detail, c.deleted_at,
               EXISTS (SELECT 1 FROM orders o WHERE o.customer_id = c.id) AS in_orders,
               0 AS category_deleted
        FROM customers c
        WHERE c.deleted_at IS NOT NULL
        UNION ALL
        SELECT 'product', p.id, p.name, k.name, p.deleted_at,
               EXISTS (SELECT 1 FROM order_lines l WHERE l.product_id = p.id),
               k.deleted_at IS NOT NULL
        FROM products p
        INNER JOIN categories k ON k.id = p.category_id
        WHERE p.deleted_at IS NOT NULL";

    /**
     * Liste paginée, suppression la plus récente d'abord.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public static function paginate(string $type, string $search, int $page, int $perPage = 10): array
    {
        $where = ['1 = 1'];
        $parameters = [];

        if (isset(self::TYPES[$type])) {
            $where[] = 't.type = :type';
            $parameters['type'] = $type;
        }
        if ($search !== '') {
            $where[] = '(t.label LIKE :search OR t.detail LIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        $from = 'FROM (' . self::ITEMS . ') t WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $count = $pdo->prepare("SELECT COUNT(*) {$from}");
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $statement = $pdo->prepare(
            "SELECT t.* {$from}
             ORDER BY t.deleted_at DESC, t.type ASC, t.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue('limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** Élément de la corbeille, ou null s'il n'existe pas ou n'est pas supprimé. */
    public static function find(string $type, int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT t.* FROM (' . self::ITEMS . ') t WHERE t.type = :type AND t.id = :id'
        );
        $statement->bindValue('type', $type);
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->execute();
        $item = $statement->fetch();

        return $item === false ? null : $item;
    }

    /** Renvoie false si l'élément n'est plus dans la corbeille (déjà restauré, par exemple). */
    public static function restore(string $type, int $id): bool
    {
        $table = self::TABLES[$type];
        $statement = Database::connection()->prepare(
            "UPDATE {$table}
             SET deleted_at = NULL, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NOT NULL"
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /**
     * Suppression définitive, uniquement pour un élément déjà dans la corbeille. Les clés étrangères
     * (ON DELETE RESTRICT) refusent un élément lié à des commandes : le contrôleur vérifie avant.
     */
    public static function purge(string $type, int $id): bool
    {
        $table = self::TABLES[$type];
        $statement = Database::connection()->prepare(
            "DELETE FROM {$table} WHERE id = :id AND deleted_at IS NOT NULL"
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}

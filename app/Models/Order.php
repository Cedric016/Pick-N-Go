<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;

final class Order
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    /** Une commande est en retard si elle est validée depuis plus de ce nombre de jours sans être livrée. */
    public const LATE_AFTER_DAYS = 3;

    /**
     * Condition SQL « commande en retard » (alias o = orders), partagée par l'alerte et la liste.
     * La date de validation vient de l'historique ; à défaut (commande plus ancienne que
     * l'historique), la dernière modification puis la date de création sont utilisées.
     */
    public const LATE_CONDITION = "o.status = 'validated'
        AND COALESCE(
            (SELECT MAX(h.created_at)
             FROM order_status_history h
             WHERE h.order_id = o.id AND h.new_status = 'validated'),
            o.updated_at,
            o.created_at
        ) < datetime('now', '-" . self::LATE_AFTER_DAYS . " days')";

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_VALIDATED,
        self::STATUS_DELIVERED,
        self::STATUS_CANCELLED,
    ];

    /** Libellés affichés à l'utilisateur ; les valeurs enregistrées restent celles de STATUSES. */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Brouillon',
        self::STATUS_VALIDATED => 'Validée',
        self::STATUS_DELIVERED => 'Livrée',
        self::STATUS_CANCELLED => 'Annulée',
    ];

    public static function search(array $filters, ?int $customerId = null): array
    {
        // Les commandes restent visibles même si le client a été supprimé logiquement
        // (historique conservé) : pas de filtre sur c.deleted_at ici.
        $sql = '
            SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
                   c.first_name, c.last_name
            FROM orders o
            INNER JOIN customers c ON c.id = o.customer_id
            WHERE 1 = 1';
        $parameters = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (
                o.order_number LIKE :search
                OR c.first_name LIKE :search
                OR c.last_name LIKE :search
                OR c.email LIKE :search
            )';
            $parameters['search'] = '%' . $search . '%';
        }

        if ($customerId !== null) {
            $sql .= ' AND o.customer_id = :customer_id';
            $parameters['customer_id'] = $customerId;
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' AND o.status = :status';
            $parameters['status'] = $status;
        }

        if (!empty($filters['late'])) {
            $sql .= ' AND ' . self::LATE_CONDITION;
        }

        $from = (string) ($filters['from'] ?? '');
        if ($from !== '') {
            $sql .= ' AND date(o.created_at) >= date(:from)';
            $parameters['from'] = $from;
        }

        $to = (string) ($filters['to'] ?? '');
        if ($to !== '') {
            $sql .= ' AND date(o.created_at) <= date(:to)';
            $parameters['to'] = $to;
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $sql .= ' AND EXISTS (
                SELECT 1
                FROM order_lines l
                INNER JOIN products p ON p.id = l.product_id
                WHERE l.order_id = o.id AND p.category_id = :category_id
            )';
            $parameters['category_id'] = $categoryId;
        }

        $sortColumns = [
            'order_number' => 'o.order_number',
            'customer' => 'c.last_name',
            'status' => 'o.status',
            'total' => 'o.total_amount',
            'created_at' => 'o.created_at',
        ];
        $sort = (string) ($filters['sort'] ?? 'created_at');
        $sortSql = $sortColumns[$sort] ?? $sortColumns['created_at'];
        $direction = strtoupper((string) ($filters['direction'] ?? 'desc'));
        $direction = $direction === 'ASC' ? 'ASC' : 'DESC';

        $sql .= " ORDER BY {$sortSql} {$direction}, o.id {$direction}";
        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT o.id, o.customer_id, o.order_number, o.status, o.total_amount,
                    o.created_at, o.updated_at,
                    c.first_name, c.last_name, c.email
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             WHERE o.id = :id'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();

        if ($order === false) {
            return null;
        }

        $order['lines'] = self::lines($id);

        return $order;
    }

    public static function create(int $customerId, array $lines, ?int $userId = null): int
    {
        $pdo = Database::connection();
        // Déjà dans une transaction (FormSubmission::create) : c'est elle qui valide ou annule l'ensemble.
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $orderNumber = 'CMD-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $statement = $pdo->prepare(
                'INSERT INTO orders (customer_id, order_number, status, total_amount)
                 VALUES (:customer_id, :order_number, :status, 0)'
            );
            $statement->execute([
                'customer_id' => $customerId,
                'order_number' => $orderNumber,
                'status' => self::STATUS_DRAFT,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            self::recordHistory($pdo, $orderId, null, self::STATUS_DRAFT, $userId);

            self::replaceLines($pdo, $orderId, $lines);
            if ($ownsTransaction) {
                $pdo->commit();
            }

            return $orderId;
        } catch (\Throwable $exception) {
            if ($ownsTransaction) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function update(int $id, array $lines): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                'SELECT id FROM orders WHERE id = :id AND status = :status'
            );
            $statement->execute(['id' => $id, 'status' => self::STATUS_DRAFT]);

            if ($statement->fetch() === false) {
                throw new RuntimeException('Cette commande ne peut plus être modifiée.');
            }

            self::replaceLines($pdo, $id, $lines);
            $pdo->commit();

            return true;
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public static function setStatus(int $id, string $status, ?int $userId = null): bool
    {
        $order = self::find($id);
        if ($order === null || !in_array($status, self::STATUSES, true)) {
            return false;
        }

        $allowed = [
            self::STATUS_DRAFT => [self::STATUS_VALIDATED, self::STATUS_CANCELLED],
            self::STATUS_VALIDATED => [self::STATUS_DELIVERED, self::STATUS_CANCELLED],
            self::STATUS_DELIVERED => [],
            self::STATUS_CANCELLED => [],
        ];

        if (!in_array($status, $allowed[$order['status']], true)) {
            return false;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                'UPDATE orders SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $statement->execute(['id' => $id, 'status' => $status]);
            self::recordHistory($pdo, $id, (string) $order['status'], $status, $userId);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return true;
    }

    /** Historique des statuts, du plus ancien au plus récent, avec l'auteur de chaque changement. */
    public static function history(int $orderId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.email AS user_email
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll();
    }

    private static function recordHistory(\PDO $pdo, int $orderId, ?string $from, string $to, ?int $userId): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, user_id)
             VALUES (:order_id, :old_status, :new_status, :user_id)'
        );
        $statement->execute([
            'order_id' => $orderId,
            'old_status' => $from,
            'new_status' => $to,
            'user_id' => $userId,
        ]);
    }

    private static function lines(int $orderId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT l.id, l.product_id, l.quantity, l.unit_price,
                    p.name AS product_name
             FROM order_lines l
             INNER JOIN products p ON p.id = l.product_id
             WHERE l.order_id = :order_id
             ORDER BY l.id ASC'
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll();
    }

    private static function replaceLines(PDO $pdo, int $orderId, array $lines): void
    {
        if ($lines === []) {
            throw new RuntimeException('Une commande doit contenir au moins une ligne.');
        }

        $delete = $pdo->prepare('DELETE FROM order_lines WHERE order_id = :order_id');
        $delete->execute(['order_id' => $orderId]);

        $insert = $pdo->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
             VALUES (:order_id, :product_id, :quantity, :unit_price)'
        );
        $product = $pdo->prepare(
            'SELECT price FROM products WHERE id = :id AND deleted_at IS NULL'
        );
        $total = 0.0;

        foreach ($lines as $line) {
            $product->execute(['id' => $line['product_id']]);
            $price = $product->fetchColumn();

            if ($price === false) {
                throw new RuntimeException('Un produit sélectionné n’existe plus.');
            }

            $unitPrice = (float) $price;
            $quantity = (int) $line['quantity'];
            $insert->execute([
                'order_id' => $orderId,
                'product_id' => $line['product_id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);
            $total += $unitPrice * $quantity;
        }

        $update = $pdo->prepare(
            'UPDATE orders SET total_amount = :total, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $update->execute(['id' => $orderId, 'total' => $total]);
    }
}

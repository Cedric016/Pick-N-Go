<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Customer
{
    public static function allActive(): array
    {
        return Database::connection()->query(
            'SELECT id, first_name, last_name, email
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY last_name ASC, first_name ASC'
        )->fetchAll();
    }

    public static function paginate(string $search = '', int $page = 1, int $perPage = 10, bool $deleted = false): array
    {
        $page = max(1, $page);
        $search = trim($search);
        $pdo = Database::connection();

        $where = $deleted ? 'deleted_at IS NOT NULL' : 'deleted_at IS NULL';
        $parameters = [];

        if ($search !== '') {
            $where .= ' AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search OR phone LIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        $countStatement = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE {$where}");
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $parameters['limit'] = $perPage;
        $parameters['offset'] = ($page - 1) * $perPage;

        $statement = $pdo->prepare(
            "SELECT id, first_name, last_name, email, phone, address, created_at, updated_at
             FROM customers
             WHERE {$where}
             ORDER BY last_name ASC, first_name ASC, id ASC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, first_name, last_name, email, phone, address, created_at, updated_at
             FROM customers
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $customer = $statement->fetch();

        return $customer === false ? null : $customer;
    }

    /** Fiche d'un client, supprimé logiquement ou non (suppression définitive uniquement). */
    public static function findAny(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, first_name, last_name, email, phone, address, created_at, updated_at, deleted_at
             FROM customers
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $customer = $statement->fetch();

        return $customer === false ? null : $customer;
    }

    /**
     * Les clients supprimés logiquement comptent aussi : la contrainte UNIQUE de la base
     * s'applique à toutes les lignes, une adresse ignorée ici provoquerait une erreur 500.
     */
    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        if ($email === '') {
            return false;
        }

        $sql = 'SELECT COUNT(*) FROM customers WHERE email = :email';
        $parameters = ['email' => $email];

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
            'INSERT INTO customers (first_name, last_name, email, phone, address)
             VALUES (:first_name, :last_name, :email, :phone, :address)'
        );
        $statement->execute([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'address' => $data['address'] !== '' ? $data['address'] : null,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE customers
             SET first_name = :first_name,
                 last_name = :last_name,
                 email = :email,
                 phone = :phone,
                 address = :address,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );

        return $statement->execute([
            'id' => $id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'address' => $data['address'] !== '' ? $data['address'] : null,
        ]);
    }

    public static function softDelete(int $id): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE customers
             SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );

        return $statement->execute(['id' => $id]);
    }

    /** Indique si le client a au moins une commande (toutes dates et statuts confondus). */
    public static function hasOrders(int $id): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM orders WHERE customer_id = :id'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Suppression définitive. La clé étrangère orders.customer_id (ON DELETE RESTRICT)
     * refuse la suppression d'un client ayant des commandes : le contrôleur vérifie avant.
     */
    public static function purge(int $id): bool
    {
        $statement = Database::connection()->prepare('DELETE FROM customers WHERE id = :id');

        return $statement->execute(['id' => $id]);
    }
}

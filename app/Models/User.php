<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;
use InvalidArgumentException;

final class User
{
    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, customer_id, email, password_hash, role, is_active FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    /** Retourne le compte seulement s'il est actif. */
    public static function findActiveById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, customer_id, email, role FROM users WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public static function emailExists(string $email): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Crée un compte. Le mot de passe doit déjà être haché (password_hash).
     * Le rôle doit appartenir à la liste connue : une valeur inconnue est refusée.
     */
    public static function create(string $email, string $passwordHash, string $role = Auth::ROLE_USER): int
    {
        if (!in_array($role, Auth::ROLES, true)) {
            throw new InvalidArgumentException('Rôle inconnu : ' . $role);
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO users (email, password_hash, role) VALUES (:email, :password_hash, :role)'
        );
        $statement->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
        ]);

        return (int) Database::connection()->lastInsertId();
    }
}

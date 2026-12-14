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
            'SELECT id, customer_id, email, password_hash, role, is_active, email_verified_at, pending_email
             FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    /** Retourne le compte seulement s'il est actif. */
    public static function findActiveById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, customer_id, email, role, email_verified_at FROM users WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $parameters = ['email' => $email];

        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $parameters['except_id'] = $exceptId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn() > 0;
    }

    /** Compte actif avec ses informations de profil (et le hash, pour vérifier le mot de passe). */
    public static function findById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, customer_id, email, password_hash, role, first_name, last_name, email_verified_at, pending_email
             FROM users WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    /** Met à jour nom, prénom et e-mail. Le rôle et le client lié ne sont jamais modifiés ici. */
    public static function updateProfile(int $id, ?string $firstName, ?string $lastName, string $email): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE users
             SET first_name = :first_name,
                 last_name = :last_name,
                 email = :email,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        return $statement->execute([
            'id' => $id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
        ]);
    }

    /** Remplace le hash du mot de passe. Le hash doit déjà être calculé (password_hash). */
    public static function updatePassword(int $id, string $passwordHash): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );

        return $statement->execute(['id' => $id, 'password_hash' => $passwordHash]);
    }

    /** Compte sans filtre d'activité, pour les jetons et l'administration. */
    public static function findAnyById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, customer_id, email, password_hash, role, is_active, first_name, last_name,
                    email_verified_at, pending_email
             FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    /** Tous les comptes, pour la gestion des rôles (administrateur). */
    public static function listAll(): array
    {
        return Database::connection()->query(
            'SELECT id, email, first_name, last_name, role, is_active, email_verified_at
             FROM users ORDER BY email ASC'
        )->fetchAll();
    }

    /** Adresse confirmée : elle remplace l'ancienne et la demande de changement en attente est close. */
    public static function markEmailVerified(int $id, string $email): void
    {
        Database::connection()->prepare(
            'UPDATE users
             SET email = :email, email_verified_at = CURRENT_TIMESTAMP, pending_email = NULL,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        )->execute(['email' => $email, 'id' => $id]);
    }

    public static function setPendingEmail(int $id, ?string $email): void
    {
        Database::connection()->prepare(
            'UPDATE users SET pending_email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        )->execute(['email' => $email, 'id' => $id]);
    }

    public static function setRole(int $id, string $role): void
    {
        if (!in_array($role, Auth::ROLES, true)) {
            throw new InvalidArgumentException('Rôle inconnu : ' . $role);
        }

        Database::connection()->prepare(
            'UPDATE users SET role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        )->execute(['role' => $role, 'id' => $id]);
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

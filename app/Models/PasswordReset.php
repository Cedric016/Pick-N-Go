<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Jetons de réinitialisation de mot de passe : valables 30 minutes, à usage unique. */
final class PasswordReset
{
    public const VALIDITY = '+30 minutes';

    /** Invalide les jetons encore ouverts d'un compte : seul le plus récent reste utilisable. */
    public static function invalidateOpenTokens(int $userId): void
    {
        Database::connection()->prepare(
            'UPDATE password_resets SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND used_at IS NULL'
        )->execute(['user_id' => $userId]);
    }

    public static function create(int $userId, string $tokenHash): void
    {
        Database::connection()->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, datetime(\'now\', :validity))'
        )->execute(['user_id' => $userId, 'token_hash' => $tokenHash, 'validity' => self::VALIDITY]);
    }

    /** Renvoie la ligne seulement si le jeton n'est ni utilisé ni expiré. */
    public static function findValid(string $tokenHash): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, user_id FROM password_resets
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > datetime(\'now\')'
        );
        $statement->execute(['token_hash' => $tokenHash]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function markUsed(int $id): void
    {
        Database::connection()->prepare(
            'UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = :id'
        )->execute(['id' => $id]);
    }
}

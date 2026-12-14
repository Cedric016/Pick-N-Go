<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Jetons de confirmation d'adresse e-mail.
 * - purpose « verify » : première confirmation de l'adresse du compte ;
 * - purpose « change » : confirmation de la nouvelle adresse (new_email) avant remplacement.
 * Valables 24 heures, à usage unique.
 */
final class EmailToken
{
    public const VALIDITY = '+24 hours';

    public static function invalidateOpenTokens(int $userId, string $purpose): void
    {
        Database::connection()->prepare(
            'UPDATE email_tokens SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND purpose = :purpose AND used_at IS NULL'
        )->execute(['user_id' => $userId, 'purpose' => $purpose]);
    }

    public static function create(int $userId, string $purpose, ?string $newEmail, string $tokenHash): void
    {
        Database::connection()->prepare(
            'INSERT INTO email_tokens (user_id, purpose, new_email, token_hash, expires_at)
             VALUES (:user_id, :purpose, :new_email, :token_hash, datetime(\'now\', :validity))'
        )->execute([
            'user_id' => $userId,
            'purpose' => $purpose,
            'new_email' => $newEmail,
            'token_hash' => $tokenHash,
            'validity' => self::VALIDITY,
        ]);
    }

    /** Renvoie la ligne seulement si le jeton est du bon type, non utilisé et non expiré. */
    public static function findValid(string $tokenHash, string $purpose): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, user_id, new_email FROM email_tokens
             WHERE token_hash = :token_hash AND purpose = :purpose
               AND used_at IS NULL AND expires_at > datetime(\'now\')'
        );
        $statement->execute(['token_hash' => $tokenHash, 'purpose' => $purpose]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function markUsed(int $id): void
    {
        Database::connection()->prepare(
            'UPDATE email_tokens SET used_at = CURRENT_TIMESTAMP WHERE id = :id'
        )->execute(['id' => $id]);
    }
}

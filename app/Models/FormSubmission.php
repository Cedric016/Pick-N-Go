<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

/**
 * Protection contre les doublons. Chaque formulaire de création porte un identifiant unique (form_token).
 * L'identifiant et l'élément créé sont enregistrés dans la même transaction : si la réponse se perd et que
 * l'utilisateur réessaie, le serveur retrouve l'élément déjà créé au lieu d'en créer un second.
 */
final class FormSubmission
{
    private const KEEP = '-7 days';

    public static function newToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** Identifiant de l'élément déjà créé par cet envoi, ou null si l'envoi est nouveau. */
    public static function findResult(mixed $token, int $userId, string $form): ?int
    {
        if (!self::isValid($token)) {
            return null;
        }

        $statement = Database::connection()->prepare(
            'SELECT result_id FROM form_submissions WHERE token = :token AND user_id = :user_id AND form = :form'
        );
        $statement->execute(['token' => $token, 'user_id' => $userId, 'form' => $form]);
        $result = $statement->fetchColumn();

        return $result === false ? null : (int) $result;
    }

    /**
     * Exécute la création et retient son résultat, en une seule transaction. Si l'une échoue,
     * rien n'est enregistré et l'utilisateur peut réessayer.
     *
     * @param callable(): int $create
     */
    public static function create(mixed $token, int $userId, string $form, callable $create): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $id = $create();

            if (self::isValid($token)) {
                $pdo->prepare('DELETE FROM form_submissions WHERE created_at < datetime(\'now\', :keep)')
                    ->execute(['keep' => self::KEEP]);
                $pdo->prepare(
                    'INSERT INTO form_submissions (token, user_id, form, result_id)
                     VALUES (:token, :user_id, :form, :result_id)'
                )->execute(['token' => $token, 'user_id' => $userId, 'form' => $form, 'result_id' => $id]);
            }

            $pdo->commit();

            return $id;
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    private static function isValid(mixed $token): bool
    {
        return is_string($token) && preg_match('/\A[0-9a-f]{32}\z/', $token) === 1;
    }
}

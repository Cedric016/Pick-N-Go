<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Lang;
use InvalidArgumentException;

/** Préférences d'un compte : langue de l'interface et notifications par e-mail. */
final class UserPreference
{
    /**
     * Un compte qui n'a rien enregistré garde les valeurs par défaut : français, notifications actives.
     *
     * @return array{language: string, notifications_enabled: bool}
     */
    public static function forUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        return [
            'language' => $row === false ? Lang::DEFAULT : (string) $row['language'],
            'notifications_enabled' => $row === false || (int) $row['notifications_enabled'] === 1,
        ];
    }

    public static function save(int $userId, string $language, bool $notificationsEnabled): void
    {
        if (!isset(Lang::AVAILABLE[$language])) {
            throw new InvalidArgumentException('Langue inconnue : ' . $language);
        }

        Database::connection()->prepare(
            'INSERT INTO user_preferences (user_id, language, notifications_enabled)
             VALUES (:user_id, :language, :notifications_enabled)
             ON CONFLICT (user_id) DO UPDATE SET
                 language = excluded.language,
                 notifications_enabled = excluded.notifications_enabled,
                 updated_at = CURRENT_TIMESTAMP'
        )->execute([
            'user_id' => $userId,
            'language' => $language,
            'notifications_enabled' => $notificationsEnabled ? 1 : 0,
        ]);
    }

    /**
     * Comptes à prévenir d'un changement de statut : celui qui a créé la commande et celui lié au client,
     * s'ils sont actifs, vérifiés et ont gardé les notifications. L'auteur du changement est exclu.
     *
     * @return list<array{email: string, language: string}>
     */
    public static function orderRecipients(int $orderId, int $actorId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.email, COALESCE(p.language, \'fr\') AS language
             FROM users u
             INNER JOIN orders o ON o.id = :order_id
             LEFT JOIN user_preferences p ON p.user_id = u.id
             WHERE u.is_active = 1
               AND u.email_verified_at IS NOT NULL
               AND COALESCE(p.notifications_enabled, 1) = 1
               AND u.id != :actor_id
               AND (
                   u.customer_id = o.customer_id
                   OR u.id IN (
                       SELECT h.user_id FROM order_status_history h
                       WHERE h.order_id = o.id AND h.old_status IS NULL
                   )
               )'
        );
        $statement->execute(['order_id' => $orderId, 'actor_id' => $actorId]);

        return $statement->fetchAll();
    }
}

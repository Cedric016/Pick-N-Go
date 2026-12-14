<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Journal des actions sensibles. Ne jamais y écrire de mot de passe, de jeton ou de hash :
 * seuls des identifiants, des libellés d'action et des indications courtes sont enregistrés.
 */
final class AuditLog
{
    public const ACTIONS = [
        'login_failed' => 'Connexion échouée',
        'account_created' => 'Compte créé',
        'email_verified' => 'Adresse e-mail vérifiée',
        'verification_sent' => 'Lien de vérification envoyé',
        'email_change_requested' => 'Changement d’adresse demandé',
        'email_changed' => 'Adresse e-mail changée',
        'password_changed' => 'Mot de passe changé',
        'password_reset_requested' => 'Réinitialisation demandée',
        'password_reset_completed' => 'Mot de passe réinitialisé',
        'customer_deleted' => 'Client supprimé (logique)',
        'customer_restored' => 'Client restauré',
        'customer_purged' => 'Client supprimé (définitif)',
        'product_deleted' => 'Produit supprimé (logique)',
        'product_restored' => 'Produit restauré',
        'product_purged' => 'Produit supprimé (définitif)',
        'role_changed' => 'Rôle modifié',
    ];

    public static function record(
        string $action,
        ?int $userId = null,
        ?string $userEmail = null,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $details = null
    ): void {
        $statement = Database::connection()->prepare(
            'INSERT INTO audit_logs (user_id, user_email, action, target_type, target_id, details)
             VALUES (:user_id, :user_email, :action, :target_type, :target_id, :details)'
        );
        $statement->execute([
            'user_id' => $userId,
            'user_email' => $userEmail,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details,
        ]);
    }

    /**
     * Liste paginée, plus récente d'abord, avec filtres optionnels.
     *
     * @param array{action?: string, email?: string, from?: string, to?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public static function paginate(array $filters, int $page, int $perPage = 25): array
    {
        $where = ['1 = 1'];
        $parameters = [];

        if (isset(self::ACTIONS[$filters['action'] ?? ''])) {
            $where[] = 'l.action = :action';
            $parameters['action'] = $filters['action'];
        }
        if (($filters['email'] ?? '') !== '') {
            $where[] = 'l.user_email LIKE :email';
            $parameters['email'] = '%' . $filters['email'] . '%';
        }
        if (($filters['from'] ?? '') !== '') {
            $where[] = 'date(l.created_at) >= date(:from)';
            $parameters['from'] = $filters['from'];
        }
        if (($filters['to'] ?? '') !== '') {
            $where[] = 'date(l.created_at) <= date(:to)';
            $parameters['to'] = $filters['to'];
        }

        $clause = implode(' AND ', $where);
        $pdo = Database::connection();

        $count = $pdo->prepare("SELECT COUNT(*) FROM audit_logs l WHERE {$clause}");
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $statement = $pdo->prepare(
            "SELECT l.id, l.action, l.user_email, l.target_type, l.target_id, l.details, l.created_at
             FROM audit_logs l
             WHERE {$clause}
             ORDER BY l.created_at DESC, l.id DESC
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

    /** Nombre d'enregistrements d'une action depuis une durée SQLite (ex. « -15 minutes »). */
    public static function countSince(string $action, string $window, ?int $userId = null, ?string $email = null): int
    {
        $sql = 'SELECT COUNT(*) FROM audit_logs
                WHERE action = :action AND created_at > datetime(\'now\', :window)';
        $parameters = ['action' => $action, 'window' => $window];

        if ($userId !== null) {
            $sql .= ' AND user_id = :user_id';
            $parameters['user_id'] = $userId;
        }
        if ($email !== null) {
            $sql .= ' AND user_email = :email';
            $parameters['email'] = $email;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }
}

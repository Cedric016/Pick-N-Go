<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    public const ROLE_USER = 'utilisateur';
    public const ROLE_MANAGER = 'gestionnaire';
    public const ROLE_ADMIN = 'administrateur';

    public const ROLES = [self::ROLE_USER, self::ROLE_MANAGER, self::ROLE_ADMIN];

    /** Utilisateur connecté (id, e-mail, rôle) ou null pour un visiteur. */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function login(array $user): void
    {
        // Nouvel identifiant de session : évite la fixation de session.
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'customer_id' => $user['customer_id'] !== null ? (int) $user['customer_id'] : null,
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        unset($_SESSION['csrf_token']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();

        return $user !== null && in_array($user['role'], $roles, true);
    }

    /**
     * Arrête la requête si l'utilisateur n'a pas le droit d'accéder à la page.
     * Le visiteur est renvoyé à la connexion ; un compte sans le bon rôle reçoit une 403.
     * Le compte est relu en base à chaque appel : un compte désactivé ou un changement
     * de rôle s'applique immédiatement, sans attendre la fin de la session.
     */
    public static function requireRole(string ...$roles): void
    {
        $sessionUser = self::user();

        if ($sessionUser === null) {
            $_SESSION['flash'] = 'Connectez-vous pour accéder à cette page.';
            header('Location: /login');
            exit;
        }

        $current = User::findActiveById((int) $sessionUser['id']);

        if ($current === null) {
            self::logout();
            $_SESSION['flash'] = 'Votre session a expiré. Veuillez vous reconnecter.';
            header('Location: /login');
            exit;
        }

        // Mise à jour du rôle en session si l'administrateur l'a changé.
        $_SESSION['user']['role'] = $current['role'];
        $_SESSION['user']['customer_id'] = $current['customer_id'] !== null
            ? (int) $current['customer_id']
            : null;

        if (!in_array($current['role'], $roles, true)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Accès refusé']);
            exit;
        }
    }
}

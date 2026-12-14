<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\User;

/** Écrans réservés à l'administrateur : journal des actions sensibles et gestion des rôles. */
final class AdminController
{
    private const ADMIN_ONLY = [Auth::ROLE_ADMIN];

    public function journal(): void
    {
        Auth::requireRole(...self::ADMIN_ONLY);

        $filters = [
            'action' => (string) ($_GET['action'] ?? ''),
            'email' => trim((string) ($_GET['email'] ?? '')),
            'from' => $this->date($_GET['from'] ?? ''),
            'to' => $this->date($_GET['to'] ?? ''),
        ];
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
        $result = AuditLog::paginate($filters, (int) $page);

        View::render('admin/journal', [
            'title' => 'Journal des actions',
            'filters' => $filters,
            'result' => $result,
            'actions' => AuditLog::ACTIONS,
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function users(): void
    {
        Auth::requireRole(...self::ADMIN_ONLY);

        View::render('admin/users', [
            'title' => 'Gestion des rôles',
            'users' => User::listAll(),
            'currentUserId' => (int) Auth::user()['id'],
            'roles' => Auth::ROLES,
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function changeRole(string $id): void
    {
        Auth::requireRole(...self::ADMIN_ONLY);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithFlash('/admin/utilisateurs', 'error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT);
        $target = $userId !== false ? User::findAnyById((int) $userId) : null;
        $role = (string) ($_POST['role'] ?? '');

        if ($target === null) {
            $this->redirectWithFlash('/admin/utilisateurs', 'error', 'Compte introuvable.');
        }
        if ((int) $target['id'] === (int) Auth::user()['id']) {
            // Un administrateur ne retire pas ses propres droits : évite de se verrouiller hors de l'application.
            $this->redirectWithFlash('/admin/utilisateurs', 'error', 'Vous ne pouvez pas modifier votre propre rôle.');
        }
        if (!in_array($role, Auth::ROLES, true)) {
            $this->redirectWithFlash('/admin/utilisateurs', 'error', 'Rôle inconnu.');
        }
        if ($target['role'] === $role) {
            $this->redirectWithFlash('/admin/utilisateurs', 'success', 'Le rôle n’a pas changé.');
        }

        $previous = (string) $target['role'];
        User::setRole((int) $target['id'], $role);
        AuditLog::record(
            'role_changed',
            (int) Auth::user()['id'],
            (string) Auth::user()['email'],
            'user',
            (int) $target['id'],
            'Rôle : ' . $previous . ' → ' . $role . ' (compte ' . $target['email'] . ')'
        );

        $this->redirectWithFlash('/admin/utilisateurs', 'success', 'Le rôle a été modifié.');
    }

    private function date(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }

    private function redirectWithFlash(string $url, string $type, string $message): never
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . $url);
        exit;
    }

    private function consumeFlash(): mixed
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }
}

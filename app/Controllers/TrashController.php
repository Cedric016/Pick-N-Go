<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Lang;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Trash;

/** Corbeille : consulter et restaurer les éléments supprimés, ou les supprimer définitivement. */
final class TrashController
{
    /** Mêmes rôles que la suppression logique : qui peut supprimer peut annuler sa suppression. */
    private const RESTORERS = [Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    private const PURGERS = [Auth::ROLE_ADMIN];

    public function index(): void
    {
        Auth::requireRole(...self::RESTORERS);

        $type = (string) ($_GET['type'] ?? '');
        $type = isset(Trash::TYPES[$type]) ? $type : '';
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['default' => 1, 'min_range' => 1],
        ]);

        View::render('trash/index', [
            'title' => 'Corbeille',
            'result' => Trash::paginate($type, $search, (int) $page),
            'type' => $type,
            'search' => $search,
            'canPurge' => Auth::hasRole(...self::PURGERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function restore(string $type, string $id): void
    {
        Auth::requireRole(...self::RESTORERS);
        Auth::requireVerified();
        $this->checkCsrf();
        $item = $this->findItem($type, $id);

        if ((int) $item['category_deleted'] === 1) {
            // Le catalogue masque les produits d'une catégorie supprimée : la restauration serait invisible.
            $this->redirect('error', 'La catégorie de ce produit est supprimée : restauration impossible.');
        }

        if (Trash::restore($type, (int) $item['id'])) {
            $this->log($type . '_restored', $type, (int) $item['id']);
        }

        $this->redirect('success', Lang::get('{type} restauré : {name}.', ['type' => Lang::get(Trash::TYPES[$type]), 'name' => $item['label']]));
    }

    public function confirmPurge(string $type, string $id): void
    {
        Auth::requireRole(...self::PURGERS);

        View::render('trash/purge', [
            'title' => 'Supprimer définitivement',
            'item' => $this->findItem($type, $id),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function purge(string $type, string $id): void
    {
        Auth::requireRole(...self::PURGERS);
        Auth::requireVerified();
        $this->checkCsrf();
        $item = $this->findItem($type, $id);

        if ((int) $item['in_orders'] === 1) {
            $this->redirect('error', 'Cet élément est lié à des commandes : suppression définitive impossible.');
        }

        if (Trash::purge($type, (int) $item['id'])) {
            $this->log($type . '_purged', $type, (int) $item['id']);
        }

        $this->redirect('success', Lang::get('{type} supprimé définitivement.', ['type' => Lang::get(Trash::TYPES[$type])]));
    }

    private function findItem(string $type, string $id): array
    {
        $itemId = filter_var($id, FILTER_VALIDATE_INT);
        $item = isset(Trash::TYPES[$type]) && $itemId !== false ? Trash::find($type, (int) $itemId) : null;

        if ($item === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Élément introuvable']);
            exit;
        }

        return $item;
    }

    private function log(string $action, string $type, int $id): void
    {
        AuditLog::record($action, (int) Auth::user()['id'], (string) Auth::user()['email'], $type, $id);
    }

    private function checkCsrf(): void
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirect('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }
    }

    private function redirect(string $flashType, string $message): never
    {
        $_SESSION['flash'] = ['type' => $flashType, 'message' => $message];
        header('Location: /corbeille');
        exit;
    }

    private function consumeFlash(): mixed
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }
}

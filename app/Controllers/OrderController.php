<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Lang;
use App\Core\OrderMails;
use App\Core\View;
use App\Models\Customer;
use App\Models\Category;
use App\Models\FormSubmission;
use App\Models\Order;
use App\Models\Product;

final class OrderController
{
    private const READERS = [Auth::ROLE_USER, Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    private const WRITERS = [Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];

    public function index(): void
    {
        Auth::requireRole(...self::READERS);
        $customerId = $this->customerIdForCurrentUser();
        $filters = $this->parseFilters();

        View::render('orders/index', [
            'title' => 'Commandes',
            'orders' => Order::search($filters, $customerId),
            'canManage' => Auth::hasRole(...self::WRITERS),
            'filters' => $filters,
            'categories' => Category::all(),
            'hasFilters' => $this->hasFilters($filters),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireRole(...self::READERS);
        $order = $this->findAccessibleOrder($id);

        View::render('orders/show', [
            'title' => Lang::get('Commande') . ' ' . $order['order_number'],
            'order' => $order,
            'history' => Order::history((int) $order['id']),
            'canManage' => Auth::hasRole(...self::WRITERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(...self::READERS);
        $customerId = $this->customerIdForCurrentUser();
        $canManage = Auth::hasRole(...self::WRITERS);

        if (!$canManage && $customerId === null) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Compte non lié à un client']);
            exit;
        }

        $state = FormState::pull('order');
        View::render('orders/form', [
            'title' => 'Créer une commande',
            'order' => array_merge($this->emptyOrder($customerId), $state['values']),
            'customers' => $canManage ? Customer::allActive() : [],
            'products' => Product::all(),
            'errors' => $state['errors'],
            'action' => '/orders',
            'method' => 'POST',
            'canManage' => $canManage,
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(...self::READERS);
        Auth::requireVerified();
        $canManage = Auth::hasRole(...self::WRITERS);
        $ownCustomerId = $this->customerIdForCurrentUser();

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/orders/create', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        // Nouvel essai d'un envoi déjà enregistré (réponse perdue) : on montre l'élément, sans en créer un second.
        $userId = (int) Auth::user()['id'];
        $formToken = $_POST['form_token'] ?? null;
        $existingId = FormSubmission::findResult($formToken, $userId, 'order');
        if ($existingId !== null) {
            $this->redirectWithFlash('/orders/' . $existingId, 'Cet envoi était déjà enregistré : aucun doublon n’a été créé. Vérifiez son contenu si vous aviez changé votre saisie.');
        }

        $customerId = $canManage
            ? filter_var($_POST['customer_id'] ?? '', FILTER_VALIDATE_INT)
            : $ownCustomerId;
        $customerId = is_int($customerId) ? $customerId : null;

        $lines = $this->collectLines();
        $errors = [];

        if ($customerId === null || Customer::find($customerId) === null) {
            $errors['customer_id'] = 'Choisissez un client valide.';
        }
        if ($lines['errors'] !== []) {
            $errors = array_merge($errors, $lines['errors']);
        }

        if ($errors !== []) {
            FormState::redirect('order', '/orders/create', ['customer_id' => $customerId, 'lines' => $lines['rows']], $errors);
        }

        $id = FormSubmission::create($formToken, $userId, 'order', static fn (): int => Order::create((int) $customerId, $lines['values'], $userId));
        $this->redirectWithFlash('/orders/' . $id, 'La commande a été créée avec succès.');
    }

    public function edit(string $id): void
    {
        Auth::requireRole(...self::READERS);
        $order = $this->findAccessibleOrder($id);

        if ($order['status'] !== Order::STATUS_DRAFT) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Commande non modifiable']);
            exit;
        }

        $state = FormState::pull('order');
        View::render('orders/form', [
            'title' => 'Modifier une commande',
            'order' => array_merge($order, $state['values']),
            'customers' => [],
            'products' => Product::all(),
            'errors' => $state['errors'],
            'action' => '/orders/' . $order['id'],
            'method' => 'POST',
            'canManage' => Auth::hasRole(...self::WRITERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(...self::READERS);
        Auth::requireVerified();
        $order = $this->findAccessibleOrder($id);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/orders/' . $order['id'] . '/edit', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        if ($order['status'] !== Order::STATUS_DRAFT) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Commande non modifiable']);
            exit;
        }

        $lines = $this->collectLines();
        if ($lines['errors'] !== []) {
            FormState::redirect('order', '/orders/' . $order['id'] . '/edit', ['lines' => $lines['rows']], $lines['errors']);
        }

        Order::update((int) $order['id'], $lines['values']);
        $this->redirectWithFlash('/orders/' . $order['id'], 'La commande a été modifiée avec succès.');
    }

    public function changeStatus(string $id): void
    {
        Auth::requireRole(...self::WRITERS);
        Auth::requireVerified();
        $order = $this->findAccessibleOrder($id);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/orders/' . $order['id'], 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $status = (string) ($_POST['status'] ?? '');
        if (!Order::setStatus((int) $order['id'], $status, (int) Auth::user()['id'])) {
            $this->redirectWithError('/orders/' . $order['id'], 'Ce changement de statut n’est pas autorisé.');
        }

        OrderMails::statusChanged((int) $order['id'], (string) $order['order_number'], $status, (int) Auth::user()['id']);
        $this->redirectWithFlash('/orders/' . $order['id'], 'Le statut de la commande a été mis à jour.');
    }

    private function findAccessibleOrder(string $id): array
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT);
        $order = $orderId !== false ? Order::find((int) $orderId) : null;

        if ($order === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Commande introuvable']);
            exit;
        }

        if (!Auth::hasRole(...self::WRITERS) && (int) $order['customer_id'] !== $this->customerIdForCurrentUser()) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Accès refusé']);
            exit;
        }

        return $order;
    }

    private function customerIdForCurrentUser(): ?int
    {
        $customerId = Auth::user()['customer_id'] ?? null;

        return $customerId !== null ? (int) $customerId : null;
    }

    private function parseFilters(): array
    {
        $sort = (string) ($_GET['sort'] ?? 'created_at');
        if (!in_array($sort, ['order_number', 'customer', 'status', 'total', 'created_at'], true)) {
            $sort = 'created_at';
        }

        $direction = strtolower((string) ($_GET['direction'] ?? 'desc'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $status = (string) ($_GET['status'] ?? '');
        if (!in_array($status, Order::STATUSES, true)) {
            $status = '';
        }

        $from = $this->parseDate($_GET['from'] ?? null);
        $to = $this->parseDate($_GET['to'] ?? null);
        $categoryId = filter_var($_GET['category_id'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'sort' => $sort,
            'direction' => $direction,
            'status' => $status,
            'late' => ($_GET['late'] ?? '') === '1' ? '1' : '',
            'from' => $from,
            'to' => $to,
            'category_id' => $categoryId === false ? 0 : (int) $categoryId,
        ];
    }

    private function parseDate(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value
            ? $value
            : '';
    }

    private function hasFilters(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['status'] !== ''
            || $filters['late'] !== ''
            || $filters['from'] !== ''
            || $filters['to'] !== ''
            || $filters['category_id'] > 0;
    }

    private function emptyOrder(?int $customerId): array
    {
        return [
            'id' => null,
            'customer_id' => $customerId,
            'status' => Order::STATUS_DRAFT,
            'lines' => [['product_id' => '', 'quantity' => 1]],
        ];
    }

    /**
     * Valide les lignes envoyées par le formulaire.
     * - values : lignes valides, prêtes à être enregistrées ;
     * - rows : saisie brute de toutes les lignes, pour la réafficher après une erreur ;
     * - errors : message à afficher près de la liste des lignes.
     */
    private function collectLines(): array
    {
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];

        if (!is_array($productIds) || !is_array($quantities)) {
            return ['values' => [], 'rows' => [], 'errors' => ['lines' => 'Ajoutez au moins une ligne valide.']];
        }

        $values = [];
        $rows = [];
        $errors = [];

        foreach ($productIds as $index => $rawProductId) {
            $rawQuantity = $quantities[$index] ?? '';
            $rows[] = [
                'product_id' => is_scalar($rawProductId) ? (string) $rawProductId : '',
                'quantity' => is_scalar($rawQuantity) ? (string) $rawQuantity : '',
            ];

            $productId = filter_var($rawProductId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($productId === false || $quantity === false) {
                $errors['lines'] = 'Chaque ligne doit avoir un produit et une quantité supérieure à 0.';
                continue;
            }

            if (Product::find((int) $productId) === null) {
                $errors['lines'] = 'Un produit sélectionné n’existe plus. Choisissez-le à nouveau.';
                continue;
            }

            $values[] = ['product_id' => (int) $productId, 'quantity' => (int) $quantity];
        }

        if ($rows === []) {
            $errors['lines'] = 'Ajoutez au moins une ligne valide.';
        }

        return ['values' => $values, 'rows' => $rows, 'errors' => $errors];
    }

    private function redirectWithFlash(string $url, string $message): never
    {
        $_SESSION['flash'] = ['type' => 'success', 'message' => $message];
        header('Location: ' . $url);
        exit;
    }

    private function redirectWithError(string $url, string $message): never
    {
        $_SESSION['flash'] = ['type' => 'error', 'message' => $message];
        header('Location: ' . $url);
        exit;
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        if (is_string($flash) && $flash !== '') {
            return ['type' => 'success', 'message' => $flash];
        }

        if (
            is_array($flash)
            && in_array($flash['type'] ?? null, ['success', 'error'], true)
            && is_string($flash['message'] ?? null)
        ) {
            return $flash;
        }

        return null;
    }
}

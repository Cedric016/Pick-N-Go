<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\View;
use App\Models\Customer;
use App\Models\FormSubmission;

final class CustomerController
{
    /** Consulter et saisir les clients. */
    private const WRITERS = [Auth::ROLE_USER, Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    /** Supprimer un client (suppression logique). */
    private const DELETERS = [Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    /** Supprimer définitivement un client (administrateur uniquement). */
    private const PURGERS = [Auth::ROLE_ADMIN];

    public function index(): void
    {
        Auth::requireRole(...self::WRITERS);
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['default' => 1, 'min_range' => 1],
        ]);
        $result = Customer::paginate($search, (int) $page);

        View::render('customers/index', [
            'title' => 'Gestion des clients',
            'customers' => $result['items'],
            'search' => $search,
            'page' => $result['page'],
            'pages' => $result['pages'],
            'total' => $result['total'],
            'canDelete' => Auth::hasRole(...self::DELETERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireRole(...self::WRITERS);
        $customer = $this->findCustomer($id);

        View::render('customers/show', [
            'title' => 'Fiche client',
            'customer' => $customer,
            'canDelete' => Auth::hasRole(...self::DELETERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(...self::WRITERS);
        $state = FormState::pull('customer');
        View::render('customers/form', [
            'title' => 'Créer un client',
            'customer' => array_merge($this->emptyCustomer(), $state['values']),
            'errors' => $state['errors'],
            'action' => '/customers',
            'method' => 'POST',
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(...self::WRITERS);
        Auth::requireVerified();
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/customers/create', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        // Nouvel essai d'un envoi déjà enregistré (réponse perdue) : on montre l'élément, sans en créer un second.
        $userId = (int) Auth::user()['id'];
        $formToken = $_POST['form_token'] ?? null;
        $existingId = FormSubmission::findResult($formToken, $userId, 'customer');
        if ($existingId !== null) {
            $this->redirectWithFlash('/customers/' . $existingId, 'Cet envoi était déjà enregistré : aucun doublon n’a été créé. Vérifiez son contenu si vous aviez changé votre saisie.');
        }

        $data = $this->collectAndValidate();
        if ($data['errors'] !== []) {
            FormState::redirect('customer', '/customers/create', $data['values'], $data['errors']);
        }

        $id = FormSubmission::create($formToken, $userId, 'customer', static fn (): int => Customer::create($data['values']));
        $this->redirectWithFlash('/customers/' . $id, 'Le client a été créé avec succès.');
    }

    public function edit(string $id): void
    {
        Auth::requireRole(...self::WRITERS);
        $customer = $this->findCustomer($id);
        $state = FormState::pull('customer');

        View::render('customers/form', [
            'title' => 'Modifier un client',
            'customer' => array_merge($customer, $state['values']),
            'errors' => $state['errors'],
            'action' => '/customers/' . $customer['id'],
            'method' => 'POST',
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(...self::WRITERS);
        Auth::requireVerified();
        $customer = $this->findCustomer($id);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/customers/' . $customer['id'] . '/edit', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $data = $this->collectAndValidate((int) $customer['id']);
        if ($data['errors'] !== []) {
            FormState::redirect('customer', '/customers/' . $customer['id'] . '/edit', $data['values'], $data['errors']);
        }

        Customer::update((int) $customer['id'], $data['values']);
        $this->redirectWithFlash('/customers/' . $customer['id'], 'Le client a été modifié avec succès.');
    }

    public function confirmDelete(string $id): void
    {
        Auth::requireRole(...self::DELETERS);
        $customer = $this->findCustomer($id);

        View::render('customers/delete', [
            'title' => 'Supprimer un client',
            'customer' => $customer,
            'canPurge' => Auth::hasRole(...self::PURGERS),
            'hasOrders' => Customer::hasOrders((int) $customer['id']),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function destroy(string $id): void
    {
        Auth::requireRole(...self::DELETERS);
        Auth::requireVerified();
        $customer = $this->findCustomer($id);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/customers/' . $customer['id'] . '/delete', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        Customer::softDelete((int) $customer['id']);
        \App\Models\AuditLog::record('customer_deleted', (int) Auth::user()['id'], (string) Auth::user()['email'], 'customer', (int) $customer['id']);
        $this->redirectWithFlash('/customers', 'Le client a été placé dans la corbeille.');
    }

    public function purge(string $id): void
    {
        Auth::requireRole(...self::PURGERS);
        Auth::requireVerified();
        $customer = $this->findCustomer($id);
        $customerPath = '/customers/' . $customer['id'] . '/delete';

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError($customerPath, 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        if (Customer::hasOrders((int) $customer['id'])) {
            $this->redirectWithError($customerPath, 'Ce client a des commandes : suppression définitive impossible. Utilisez la suppression logique.');
        }

        Customer::purge((int) $customer['id']);
        \App\Models\AuditLog::record('customer_purged', (int) Auth::user()['id'], (string) Auth::user()['email'], 'customer', (int) $customer['id']);
        $this->redirectWithFlash('/customers', 'Le client a été supprimé définitivement.');
    }

    private function findCustomer(string $id): array
    {
        $customerId = filter_var($id, FILTER_VALIDATE_INT);
        $customer = $customerId !== false ? Customer::find((int) $customerId) : null;

        if ($customer === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Client introuvable']);
            exit;
        }

        return $customer;
    }

    private function emptyCustomer(): array
    {
        return [
            'id' => null,
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
        ];
    }

    private function collectAndValidate(?int $exceptId = null): array
    {
        $values = [
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
        ];
        $errors = [];

        if ($values['first_name'] === '' || mb_strlen($values['first_name']) < 2) {
            $errors['first_name'] = 'Le prénom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($values['first_name']) > 80) {
            $errors['first_name'] = 'Le prénom ne doit pas dépasser 80 caractères.';
        }

        if ($values['last_name'] === '' || mb_strlen($values['last_name']) < 2) {
            $errors['last_name'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($values['last_name']) > 80) {
            $errors['last_name'] = 'Le nom ne doit pas dépasser 80 caractères.';
        }

        if ($values['email'] !== '') {
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            } elseif (mb_strlen($values['email']) > 180) {
                $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 180 caractères.';
            } elseif (Customer::emailExists($values['email'], $exceptId)) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée par un client (actif ou supprimé).';
            }
        }

        if (mb_strlen($values['phone']) > 30) {
            $errors['phone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        }
        if (mb_strlen($values['address']) > 255) {
            $errors['address'] = 'L’adresse ne doit pas dépasser 255 caractères.';
        }

        return ['values' => $values, 'errors' => $errors];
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

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\View;
use App\Models\Category;
use App\Models\FormSubmission;
use App\Models\Product;

final class ProductController
{
    private const READERS = [Auth::ROLE_USER, Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    private const WRITERS = [Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    /** Suppression logique d'un produit. */
    private const DELETERS = [Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    /** Suppression définitive d'un produit (administrateur uniquement). */
    private const PURGERS = [Auth::ROLE_ADMIN];

    public function index(): void
    {
        $this->allowVisitors();
        // Le filtre « stock bas » sert à la gestion : il est ignoré pour un visiteur.
        $lowStockOnly = Auth::check() && ($_GET['stock'] ?? '') === 'bas';
        View::render('products/index', [
            'title' => 'Catalogue',
            'products' => Product::all($lowStockOnly),
            'lowStockOnly' => $lowStockOnly,
            'lowStockThreshold' => Product::LOW_STOCK_THRESHOLD,
            'canWrite' => Auth::hasRole(...self::WRITERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(string $id): void
    {
        $this->allowVisitors();
        $product = $this->findProduct($id);

        View::render('products/show', [
            'title' => $product['name'],
            'product' => $product,
            'canWrite' => Auth::hasRole(...self::WRITERS),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(...self::WRITERS);
        $state = FormState::pull('product');
        View::render('products/form', [
            'title' => 'Ajouter un produit',
            'product' => array_merge($this->emptyProduct(), $state['values']),
            'categories' => Category::all(),
            'errors' => $state['errors'],
            'action' => '/products',
            'method' => 'POST',
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(...self::WRITERS);
        Auth::requireVerified();

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/products/create', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        // Nouvel essai d'un envoi déjà enregistré (réponse perdue) : on montre l'élément, sans en créer un second.
        $userId = (int) Auth::user()['id'];
        $formToken = $_POST['form_token'] ?? null;
        $existingId = FormSubmission::findResult($formToken, $userId, 'product');
        if ($existingId !== null) {
            $this->redirectWithFlash('/products/' . $existingId, 'Cet envoi était déjà enregistré : aucun doublon n’a été créé. Vérifiez son contenu si vous aviez changé votre saisie.');
        }

        $data = $this->collectAndValidate();
        if ($data['errors'] !== []) {
            FormState::redirect('product', '/products/create', $data['values'], $data['errors']);
        }

        $id = FormSubmission::create($formToken, $userId, 'product', static fn (): int => Product::create($data['values']));
        $this->redirectWithFlash('/products/' . $id, 'Le produit a été créé avec succès.');
    }

    public function edit(string $id): void
    {
        Auth::requireRole(...self::WRITERS);
        $product = $this->findProduct($id);
        $state = FormState::pull('product');

        View::render('products/form', [
            'title' => 'Modifier un produit',
            'product' => array_merge($product, $state['values']),
            'categories' => Category::all(),
            'errors' => $state['errors'],
            'action' => '/products/' . $product['id'],
            'method' => 'POST',
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(...self::WRITERS);
        Auth::requireVerified();
        $product = $this->findProduct($id);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError('/products/' . $product['id'] . '/edit', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $data = $this->collectAndValidate((int) $product['id']);
        if ($data['errors'] !== []) {
            FormState::redirect('product', '/products/' . $product['id'] . '/edit', $data['values'], $data['errors']);
        }

        Product::update((int) $product['id'], $data['values']);
        $this->redirectWithFlash('/products/' . $product['id'], 'Le produit a été modifié avec succès.');
    }

    public function confirmDelete(string $id): void
    {
        Auth::requireRole(...self::DELETERS);
        $product = $this->findProduct($id);

        View::render('products/delete', [
            'title' => 'Supprimer un produit',
            'product' => $product,
            'canPurge' => Auth::hasRole(...self::PURGERS),
            'inOrders' => Product::hasOrderLines((int) $product['id']),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function destroy(string $id): void
    {
        Auth::requireRole(...self::DELETERS);
        Auth::requireVerified();
        $product = $this->findProduct($id);
        $deletePath = '/products/' . $product['id'] . '/delete';

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError($deletePath, 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        Product::softDelete((int) $product['id']);
        \App\Models\AuditLog::record('product_deleted', (int) Auth::user()['id'], (string) Auth::user()['email'], 'product', (int) $product['id']);
        $this->redirectWithFlash('/products', 'Le produit a été placé dans la corbeille.');
    }

    public function purge(string $id): void
    {
        Auth::requireRole(...self::PURGERS);
        Auth::requireVerified();
        $product = $this->findProduct($id);
        $deletePath = '/products/' . $product['id'] . '/delete';

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithError($deletePath, 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        if (Product::hasOrderLines((int) $product['id'])) {
            $this->redirectWithError($deletePath, 'Ce produit figure dans des commandes : suppression définitive impossible. Utilisez la suppression logique.');
        }

        Product::purge((int) $product['id']);
        \App\Models\AuditLog::record('product_purged', (int) Auth::user()['id'], (string) Auth::user()['email'], 'product', (int) $product['id']);
        $this->redirectWithFlash('/products', 'Le produit a été supprimé définitivement.');
    }

    /**
     * Le catalogue est public. Pour une personne connectée, le compte est quand même relu en base,
     * afin que les boutons affichés correspondent à son rôle actuel.
     */
    private function allowVisitors(): void
    {
        if (Auth::check()) {
            Auth::requireRole(...self::READERS);
        }
    }

    private function findProduct(string $id): array
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT);
        $product = $productId !== false ? Product::find((int) $productId) : null;

        if ($product === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Produit introuvable']);
            exit;
        }

        return $product;
    }

    private function emptyProduct(): array
    {
        return [
            'id' => null,
            'category_id' => '',
            'name' => '',
            'description' => '',
            'price' => '',
            'stock_quantity' => '',
        ];
    }

    private function collectAndValidate(?int $exceptId = null): array
    {
        $values = [
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'stock_quantity' => trim((string) ($_POST['stock_quantity'] ?? '')),
        ];
        $errors = [];

        $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($categoryId === false || Category::find((int) $categoryId) === null) {
            $errors['category_id'] = 'Choisissez une catégorie valide.';
        } else {
            $values['category_id'] = (int) $categoryId;
        }

        if ($values['name'] === '' || mb_strlen($values['name']) < 2) {
            $errors['name'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($values['name']) > 120) {
            $errors['name'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }

        if (mb_strlen($values['description']) > 1000) {
            $errors['description'] = 'La description ne doit pas dépasser 1000 caractères.';
        }

        $price = filter_var($values['price'], FILTER_VALIDATE_FLOAT);
        if ($price === false || $price < 0 || abs($price - round($price, 2)) > 0.000001) {
            $errors['price'] = 'Le prix doit être un nombre supérieur ou égal à 0, avec au plus 2 décimales.';
        } else {
            $values['price'] = (float) $price;
        }

        $stock = filter_var($values['stock_quantity'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);
        if ($stock === false) {
            $errors['stock_quantity'] = 'Le stock doit être un entier supérieur ou égal à 0.';
        } else {
            $values['stock_quantity'] = (int) $stock;
        }

        if (
            !isset($errors['category_id'])
            && !isset($errors['name'])
            && Product::nameExists($values['name'], (int) $values['category_id'], $exceptId)
        ) {
            $errors['name'] = 'Un produit portant ce nom existe déjà dans cette catégorie (actif ou supprimé).';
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

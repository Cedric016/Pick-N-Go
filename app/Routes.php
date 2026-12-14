<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\EmailVerificationController;
use App\Controllers\PasswordResetController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\ProfileController;
use App\Controllers\TrashController;
use App\Core\View;

Flight::route('GET /', [new HomeController(), 'index']);
Flight::route('GET /products', [new ProductController(), 'index']);
Flight::route('GET /products/create', [new ProductController(), 'create']);
Flight::route('POST /products', [new ProductController(), 'store']);
Flight::route('GET /products/@id', [new ProductController(), 'show']);
Flight::route('GET /products/@id/edit', [new ProductController(), 'edit']);
Flight::route('POST /products/@id', [new ProductController(), 'update']);
Flight::route('GET /products/@id/delete', [new ProductController(), 'confirmDelete']);
Flight::route('POST /products/@id/delete', [new ProductController(), 'destroy']);
Flight::route('POST /products/@id/purge', [new ProductController(), 'purge']);
Flight::route('GET /orders', [new OrderController(), 'index']);
Flight::route('GET /orders/create', [new OrderController(), 'create']);
Flight::route('POST /orders', [new OrderController(), 'store']);
Flight::route('GET /orders/@id', [new OrderController(), 'show']);
Flight::route('GET /orders/@id/edit', [new OrderController(), 'edit']);
Flight::route('POST /orders/@id', [new OrderController(), 'update']);
Flight::route('POST /orders/@id/status', [new OrderController(), 'changeStatus']);
Flight::route('GET /customers', [new CustomerController(), 'index']);
Flight::route('GET /customers/create', [new CustomerController(), 'create']);
Flight::route('POST /customers', [new CustomerController(), 'store']);
Flight::route('GET /customers/@id', [new CustomerController(), 'show']);
Flight::route('GET /customers/@id/edit', [new CustomerController(), 'edit']);
Flight::route('POST /customers/@id', [new CustomerController(), 'update']);
Flight::route('GET /customers/@id/delete', [new CustomerController(), 'confirmDelete']);
Flight::route('POST /customers/@id/delete', [new CustomerController(), 'destroy']);
Flight::route('POST /customers/@id/purge', [new CustomerController(), 'purge']);

Flight::route('GET /corbeille', [new TrashController(), 'index']);
Flight::route('POST /corbeille/@type/@id/restore', [new TrashController(), 'restore']);
Flight::route('GET /corbeille/@type/@id/purge', [new TrashController(), 'confirmPurge']);
Flight::route('POST /corbeille/@type/@id/purge', [new TrashController(), 'purge']);

Flight::route('GET /dashboard', [new DashboardController(), 'index']);

Flight::route('GET /profile', [new ProfileController(), 'show']);
Flight::route('POST /profile', [new ProfileController(), 'update']);
Flight::route('POST /profile/preferences', [new ProfileController(), 'updatePreferences']);
Flight::route('POST /profile/password', [new ProfileController(), 'changePassword']);

Flight::route('GET /login', [new AuthController(), 'showLogin']);
Flight::route('POST /login', [new AuthController(), 'login']);
Flight::route('GET /register', [new AuthController(), 'showRegister']);
Flight::route('POST /register', [new AuthController(), 'register']);
Flight::route('POST /logout', [new AuthController(), 'logout']);

Flight::route('GET /password/forgot', [new PasswordResetController(), 'showForgot']);
Flight::route('POST /password/forgot', [new PasswordResetController(), 'sendLink']);
Flight::route('GET /password/reset/@token', [new PasswordResetController(), 'showReset']);
Flight::route('POST /password/reset/@token', [new PasswordResetController(), 'reset']);

Flight::route('GET /verify/@token', [new EmailVerificationController(), 'verify']);
Flight::route('POST /verify/resend', [new EmailVerificationController(), 'resend']);

Flight::route('GET /admin/journal', [new AdminController(), 'journal']);
Flight::route('GET /admin/utilisateurs', [new AdminController(), 'users']);
Flight::route('POST /admin/utilisateurs/@id/role', [new AdminController(), 'changeRole']);

Flight::route('GET /health', function (): void {
    Flight::json([
        'application' => 'PICK-N-GO',
        'status' => 'ok',
    ]);
});

Flight::map('notFound', function (): void {
    Flight::response()->status(404);
    View::render('errors/404', ['title' => 'Page introuvable']);
});

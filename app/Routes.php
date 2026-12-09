<?php

declare(strict_types=1);

use App\Controllers\CustomerController;
use App\Controllers\HomeController;
use App\Controllers\ProductController;
use App\Core\View;

Flight::route('GET /', [new HomeController(), 'index']);
Flight::route('GET /products', [new ProductController(), 'index']);
Flight::route('GET /customers', [new CustomerController(), 'index']);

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

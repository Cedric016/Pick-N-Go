<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Product;

final class ProductController
{
    public function index(): void
    {
        View::render('products/index', [
            'title' => 'Catalogue',
            'products' => Product::all(),
        ]);
    }
}

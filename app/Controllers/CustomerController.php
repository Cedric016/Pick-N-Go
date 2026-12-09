<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class CustomerController
{
    public function index(): void
    {
        // TODO : développer la liste, la recherche et la pagination des clients.
        View::render('customers/index', [
            'title' => 'Gestion des clients',
        ]);
    }
}

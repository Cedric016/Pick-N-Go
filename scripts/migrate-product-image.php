<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

// Ajoute la colonne image à products pour une base créée avant son introduction.
// Sans effet si la colonne existe déjà. Ne supprime aucune donnée.
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Database;

$pdo = Database::connection();
$columns = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(), 'name');

if (in_array('image', $columns, true)) {
    echo "La colonne image existe déjà dans products.\n";
    exit;
}

$pdo->exec('ALTER TABLE products ADD COLUMN image TEXT');
echo "Colonne image ajoutée à products.\n";

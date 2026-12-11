<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

// Ajoute les colonnes de profil (prénom, nom) à une base créée avant l'étape 7.
// Sans effet si elles existent déjà. Ne supprime aucune donnée.
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Database;

$pdo = Database::connection();
$columns = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
$added = [];

foreach (['first_name', 'last_name'] as $column) {
    if (!in_array($column, $columns, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN {$column} TEXT");
        $added[] = $column;
    }
}

echo $added === []
    ? "Les colonnes de profil existent déjà dans users.\n"
    : 'Colonnes ajoutées à users : ' . implode(', ', $added) . ".\n";

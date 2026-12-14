<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

// Crée la table user_preferences dans une base existante (via schema.sql, IF NOT EXISTS).
// Ne supprime aucune donnée. Peut être relancé sans effet supplémentaire.
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Database;

Database::connection()->exec((string) file_get_contents($root . '/database/schema.sql'));
echo "Table user_preferences présente.\n";

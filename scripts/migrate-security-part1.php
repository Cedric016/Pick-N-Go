<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

// Met à jour une base créée avant la partie 1 du niveau 3 :
// - ajoute users.email_verified_at et users.pending_email ;
// - crée les tables password_resets, email_tokens, audit_logs, order_status_history (via schema.sql, IF NOT EXISTS) ;
// - considère comme vérifiés les comptes existants (ils existaient avant la règle, on ne les bloque pas).
// Ne supprime aucune donnée. Peut être relancé sans effet supplémentaire.
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Database;

$pdo = Database::connection();
$columns = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
$added = [];

if (!in_array('email_verified_at', $columns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
    $pdo->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE email_verified_at IS NULL');
    $added[] = 'email_verified_at';
}
if (!in_array('pending_email', $columns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN pending_email TEXT');
    $added[] = 'pending_email';
}

$pdo->exec((string) file_get_contents($root . '/database/schema.sql'));

echo $added === []
    ? "Colonnes de vérification déjà présentes dans users. Tables vérifiées.\n"
    : 'Colonnes ajoutées à users : ' . implode(', ', $added) . ". Tables créées si absentes.\n";

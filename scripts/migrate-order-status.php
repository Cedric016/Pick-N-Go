<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Database;

$pdo = Database::connection();
$schema = (string) $pdo->query(
    "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'orders'"
)->fetchColumn();

if (str_contains($schema, "'draft'")) {
    echo "La table orders utilise déjà les statuts anglais.\n";
    exit;
}

$pdo->exec('PRAGMA foreign_keys = OFF');
$pdo->beginTransaction();

try {
    $pdo->exec('DROP TABLE IF EXISTS orders_new');
    $pdo->exec(
        "CREATE TABLE orders_new (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            order_number TEXT NOT NULL UNIQUE,
            status TEXT NOT NULL DEFAULT 'draft'
                CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
            total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
        )"
    );

    $pdo->exec(
        "INSERT INTO orders_new (
            id, customer_id, order_number, status, total_amount, created_at, updated_at
        )
        SELECT
            id,
            customer_id,
            order_number,
            CASE status
                WHEN 'en_attente' THEN 'draft'
                WHEN 'confirmee' THEN 'validated'
                WHEN 'preparee' THEN 'validated'
                WHEN 'livree' THEN 'delivered'
                WHEN 'annulee' THEN 'cancelled'
                ELSE 'draft'
            END,
            total_amount,
            created_at,
            updated_at
        FROM orders"
    );

    $pdo->exec('DROP TABLE orders');
    $pdo->exec('ALTER TABLE orders_new RENAME TO orders');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_customer_id ON orders(customer_id)');
    $pdo->commit();
    $pdo->exec('PRAGMA foreign_keys = ON');

    echo "Migration des statuts de commandes terminée.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
    fwrite(STDERR, "Échec de la migration : " . $exception->getMessage() . "\n");
    exit(1);
}

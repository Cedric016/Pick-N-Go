<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$storage = getenv('PICKNGO_STORAGE') ?: $root . DIRECTORY_SEPARATOR . 'storage';
$dbFile = $storage . DIRECTORY_SEPARATOR . 'pickngo.sqlite';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Erreur : l'extension pdo_sqlite n'est pas activée.\n");
    exit(1);
}

if (!is_dir($storage) && !mkdir($storage, 0775, true) && !is_dir($storage)) {
    fwrite(STDERR, "Erreur : impossible de créer le dossier storage.\n");
    exit(1);
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $schema = file_get_contents($root . '/database/schema.sql');
    $seed = file_get_contents($root . '/database/seed.sql');

    if ($schema === false || $seed === false) {
        throw new RuntimeException('Impossible de lire les fichiers SQL.');
    }

    $pdo->exec($schema);
    $pdo->exec($seed);

    echo "Base SQLite initialisée : {$dbFile}\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Échec de l'initialisation : " . $exception->getMessage() . "\n");
    exit(1);
}

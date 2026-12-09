<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $directory = dirname(DATABASE_PATH);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier storage.');
        }

        try {
            self::$connection = new PDO('sqlite:' . DATABASE_PATH);
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            self::$connection->exec('PRAGMA foreign_keys = ON');

            return self::$connection;
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Connexion SQLite impossible. Vérifiez que l’extension pdo_sqlite est activée.',
                0,
                $exception
            );
        }
    }
}

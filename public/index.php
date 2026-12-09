<?php

declare(strict_types=1);

// Serveur intégré de PHP (php -S) : laisser servir les fichiers statiques (CSS, JS).
if (PHP_SAPI === 'cli-server') {
    $requested = realpath(__DIR__ . (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

    if ($requested !== false && str_starts_with($requested, __DIR__ . DIRECTORY_SEPARATOR) && is_file($requested)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';
$config = require dirname(__DIR__) . '/app/Config/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

use App\Core\View;

try {
    require APP_PATH . '/Routes.php';
    Flight::start();
} catch (Throwable $exception) {
    http_response_code(500);
    echo '<h1>Une erreur est survenue</h1>';

    if (($config['debug'] ?? false) === true) {
        echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
}

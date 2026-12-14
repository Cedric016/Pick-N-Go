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
    // Cookie de session illisible par JavaScript et non envoyé par les formulaires d'un autre site.
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
}

use App\Core\View;

// Formulaire envoyé par fetch (app.js) : la redirection est donnée dans X-Redirect au lieu d'être suivie
// par fetch, qui consommerait le message « Succès » avant l'affichage de la page.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
    header_register_callback(static function (): void {
        foreach (headers_list() as $header) {
            if (stripos($header, 'Location:') === 0) {
                header_remove('Location');
                header('X-Redirect: ' . trim(substr($header, 9)));
                http_response_code(200);
                return;
            }
        }
    });
}

try {
    require APP_PATH . '/Routes.php';
    Flight::start();
} catch (Throwable $exception) {
    // Le détail technique (message SQL, chemin de fichier) reste dans le journal du serveur,
    // il n'est jamais affiché à l'utilisateur.
    error_log((string) $exception);
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Erreur | PICK-N-GO</title>'
        . '<link rel="stylesheet" href="/assets/css/style.css"></head><body><main class="container page">'
        . '<section class="empty-state"><h1>Une erreur est survenue</h1>'
        . '<p>Votre demande n’a pas pu aboutir. Revenez à la page précédente ou réessayez dans un moment.</p>'
        . '<p><a class="button" href="/">Retour à l’accueil</a></p></section></main></body></html>';
}

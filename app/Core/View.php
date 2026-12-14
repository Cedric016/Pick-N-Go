<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

require_once __DIR__ . DIRECTORY_SEPARATOR . 'helpers.php';

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $viewFile = VIEW_PATH . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('Vue introuvable : ' . $view);
        }

        $title = $data['title'] ?? 'PICK-N-GO';
        unset($data['title']);

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        require VIEW_PATH . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
    }
}

<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Envoi d'e-mails simulé : chaque message est écrit dans storage/mails/ (un fichier par message).
 * Aucun envoi réseau. Le dossier contient des liens valides : il n'est jamais versionné (.gitignore).
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): string
    {
        $directory = ROOT_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'mails';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier des e-mails simulés.');
        }

        $content = "To: {$to}\nSubject: {$subject}\nDate: " . date('c') . "\n\n{$body}\n";
        $path = $directory . DIRECTORY_SEPARATOR . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException('Impossible d’écrire l’e-mail simulé.');
        }

        return $path;
    }

    /** Adresse absolue d'une page de l'application, pour les liens envoyés par e-mail. */
    public static function url(string $path): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';

        return 'http://' . $host . $path;
    }
}

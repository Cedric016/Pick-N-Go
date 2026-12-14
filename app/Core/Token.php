<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Jetons à usage unique (réinitialisation de mot de passe, vérification d'e-mail).
 *
 * Le jeton envoyé par e-mail n'est jamais stocké : la base ne garde que son empreinte SHA-256.
 * Une fuite de la base ne permet donc pas de reprendre un compte.
 */
final class Token
{
    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

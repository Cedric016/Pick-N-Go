<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Post/Redirect/Get pour les formulaires.
 *
 * Après une erreur de saisie, on ne renvoie pas la page de réponse au POST : on redirige vers la page
 * du formulaire (GET) avec la saisie et les erreurs gardées en session. Ainsi, rafraîchir ou revenir
 * en arrière ne propose jamais de renvoyer le formulaire. La donnée est consommée à la lecture suivante.
 */
final class FormState
{
    private const KEY = 'form_state';

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    public static function redirect(string $form, string $url, array $values, array $errors): never
    {
        $_SESSION[self::KEY][$form] = ['values' => $values, 'errors' => $errors];
        header('Location: ' . $url);
        exit;
    }

    /** @return array{values: array<string, mixed>, errors: array<string, string>} */
    public static function pull(string $form): array
    {
        $state = $_SESSION[self::KEY][$form] ?? null;
        unset($_SESSION[self::KEY][$form]);

        if (!is_array($state)) {
            return ['values' => [], 'errors' => []];
        }

        return [
            'values' => is_array($state['values'] ?? null) ? $state['values'] : [],
            'errors' => is_array($state['errors'] ?? null) ? $state['errors'] : [],
        ];
    }
}

<?php

declare(strict_types=1);

// Raccourcis de traduction utilisés dans les vues (chargés par View).

/** Texte traduit, non échappé : à échapper avant affichage s'il contient des données saisies. */
function t(string $text, array $parameters = []): string
{
    return \App\Core\Lang::get($text, $parameters);
}

/** Texte traduit et échappé, prêt à être affiché dans le HTML. */
function te(string $text, array $parameters = []): string
{
    return htmlspecialchars(t($text, $parameters), ENT_QUOTES, 'UTF-8');
}

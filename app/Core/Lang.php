<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\UserPreference;

/**
 * Traduction des textes de l'interface. Le texte français écrit dans les vues sert de clé :
 * app/Lang/en.php donne sa version anglaise. Un texte absent du fichier reste affiché en français.
 */
final class Lang
{
    public const DEFAULT = 'fr';

    /** Langues proposées, chacune écrite dans sa propre langue. */
    public const AVAILABLE = ['fr' => 'Français', 'en' => 'English'];

    private static ?string $current = null;
    /** @var array<string, array<string, string>> */
    private static array $texts = [];

    /** Langue du compte connecté, relue en base à chaque requête. Un visiteur voit le français. */
    public static function current(): string
    {
        if (self::$current === null) {
            $user = Auth::user();
            self::$current = $user === null
                ? self::DEFAULT
                : UserPreference::forUser((int) $user['id'])['language'];
        }

        return self::$current;
    }

    /**
     * Traduit un texte (non échappé). Les paramètres remplacent les repères {nom}.
     *
     * @param array<string, string|int> $parameters
     */
    public static function get(string $text, array $parameters = [], ?string $language = null): string
    {
        $result = self::texts($language ?? self::current())[$text] ?? $text;

        $replacements = [];
        foreach ($parameters as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr($result, $replacements);
    }

    /** @return array<string, string> */
    private static function texts(string $language): array
    {
        if ($language === self::DEFAULT || !isset(self::AVAILABLE[$language])) {
            return [];
        }

        return self::$texts[$language] ??= require APP_PATH . DIRECTORY_SEPARATOR . 'Lang' . DIRECTORY_SEPARATOR . $language . '.php';
    }
}

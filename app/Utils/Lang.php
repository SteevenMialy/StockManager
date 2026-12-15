<?php

declare(strict_types=1);

namespace app\utils;

/**
 * Traductions des libellés : un fichier par langue dans app/lang/ (fr.php,
 * en.php), qui renvoie un tableau "clé => texte". Le français sert de langue
 * de repli si une clé manque dans la langue choisie.
 */
final class Lang
{
    public const SUPPORTED = ['fr' => 'Français', 'en' => 'English'];
    public const DEFAULT = 'fr';

    /** @var array<string, array<string, string>> */
    private static array $catalogs = [];

    /** Langue de l'utilisateur connecté (chargée depuis la base à chaque requête). */
    public static function current(): string
    {
        $locale = $_SESSION['user']['langue'] ?? self::DEFAULT;
        return isset(self::SUPPORTED[$locale]) ? $locale : self::DEFAULT;
    }

    /**
     * Traduit une clé. Les paramètres {nom} sont remplacés par leur valeur.
     * $locale permet de forcer une langue (ex. : e-mail envoyé à un autre utilisateur).
     */
    public static function t(string $key, array $params = [], ?string $locale = null): string
    {
        $locale = $locale !== null && isset(self::SUPPORTED[$locale]) ? $locale : self::current();
        $text = self::catalog($locale)[$key] ?? self::catalog(self::DEFAULT)[$key] ?? $key;

        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }
        return $text;
    }

    private static function catalog(string $locale): array
    {
        if (!isset(self::$catalogs[$locale])) {
            $file = __DIR__ . '/../lang/' . $locale . '.php';
            self::$catalogs[$locale] = is_file($file) ? require $file : [];
        }
        return self::$catalogs[$locale];
    }
}

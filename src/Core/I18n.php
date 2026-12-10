<?php
declare(strict_types=1);

namespace Vylaris\Core;

/**
 * Minimale Zweisprachigkeit (de/en). Schlüssel ist der deutsche Text; fehlt eine Übersetzung, bleibt Deutsch stehen.
 * Wahl: Cookie "vlang", sonst ui.locale aus der Konfiguration (Standard "de").
 */
final class I18n
{
    public const LANGS = ['de' => 'Deutsch', 'en' => 'English'];
    /** @var ?array<string,string> */
    private static ?array $en = null;

    public static function resolve(Request $request, string $default = 'de'): string
    {
        $c = (string) ($request->cookies['vlang'] ?? '');
        if (isset(self::LANGS[$c])) {
            return $c;
        }
        return isset(self::LANGS[$default]) ? $default : 'de';
    }

    public static function t(string $de, string $lang): string
    {
        if ($lang !== 'en') {
            return $de;
        }
        self::$en ??= require __DIR__ . '/i18n_en.php';
        return self::$en[$de] ?? $de;
    }

    /** Für Tests und Prüfungen: alle bekannten Schlüssel. */
    public static function keys(): array
    {
        self::$en ??= require __DIR__ . '/i18n_en.php';
        return array_keys(self::$en);
    }
}

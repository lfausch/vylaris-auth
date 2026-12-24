<?php
declare(strict_types=1);

namespace Vylaris\Update;

/**
 * Minimaler, sicherer Markdown-Teil für Release-Notizen und Änderungsprotokoll.
 * Alles wird zuerst HTML-escaped, erst danach werden Auszeichnungen ersetzt. Links nur mit https://github.com/…,
 * kein rohes HTML, keine Bilder. Unterstützt: Überschriften (#–###), Listen, Absätze, Codeblöcke, **fett**, *kursiv*, `Code`.
 */
final class Markdown
{
    private static function esc(string $t): string
    {
        return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function inline(string $text): string
    {
        $h = self::esc($text);
        $codes = [];
        $h = (string) preg_replace_callback('/`([^`]+)`/', static function (array $m) use (&$codes): string {
            $codes[] = '<code>' . $m[1] . '</code>';
            return "\x01" . (count($codes) - 1) . "\x02";
        }, $h);
        $h = (string) preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $h);
        $h = (string) preg_replace('/(?<![\w*])\*(?!\s)([^*\n]+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $h);
        $h = (string) preg_replace_callback('/\[([^\]]{1,200})\]\((https:\/\/github\.com\/[A-Za-z0-9._~\/?=&%#:+@-]{1,300})\)/', static fn (array $m): string => '<a class="link" href="' . $m[2] . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>', $h);
        return (string) preg_replace_callback('/\x01(\d+)\x02/', static fn (array $m): string => $codes[(int) $m[1]] ?? '', $h);
    }

    /** Eine Änderungszeile aufteilen: "Neu: Text" → [Art, Text]. Art ist new|changed|fixed|security|breaking|other. */
    public static function classify(string $item): array
    {
        $kw = 'neu|hinzugefügt|geändert|verbessert|behoben|fix|fehler|sicherheit|entfernt|veraltet|breaking|achtung';
        // "Neu: Text" oder "**Neu:** Text" – Fettdruck im Text selbst bleibt erhalten.
        if (preg_match('/^(?:\*\*(' . $kw . '):\*\*|(' . $kw . '):)\s*(.+)$/iu', $item, $m)) {
            $m = [$m[0], $m[1] !== '' ? $m[1] : $m[2], $m[3]];
            $k = mb_strtolower($m[1]);
            $kind = match (true) {
                in_array($k, ['neu', 'hinzugefügt'], true) => 'new',
                in_array($k, ['geändert', 'verbessert', 'veraltet'], true) => 'changed',
                in_array($k, ['behoben', 'fix', 'fehler'], true) => 'fixed',
                $k === 'sicherheit' => 'security',
                in_array($k, ['entfernt', 'breaking', 'achtung'], true) => 'breaking',
                default => 'other',
            };
            return [$kind, $m[2]];
        }
        return ['other', $item];
    }

    public static function block(string $md): string
    {
        $lines = preg_split('/\R/', str_replace("\t", '    ', $md)) ?: [];
        $out = '';
        $list = false;
        $code = null;
        $para = [];
        $flush = static function () use (&$out, &$para): void {
            if ($para !== []) {
                $out .= '<p>' . self::inline(implode(' ', $para)) . '</p>';
                $para = [];
            }
        };
        $close = static function () use (&$out, &$list): void {
            if ($list) {
                $out .= '</ul>';
                $list = false;
            }
        };
        foreach ($lines as $line) {
            if (str_starts_with(ltrim($line), '```')) {
                if ($code === null) {
                    $flush();
                    $close();
                    $code = [];
                } else {
                    $out .= '<pre><code>' . self::esc(implode("\n", $code)) . '</code></pre>';
                    $code = null;
                }
                continue;
            }
            if ($code !== null) {
                $code[] = $line;
                continue;
            }
            if (trim($line) === '') {
                $flush();
                $close();
            } elseif (preg_match('/^(#{1,3})\s+(.+)$/u', $line, $m)) {
                $flush();
                $close();
                $out .= '<h4>' . self::inline(trim($m[2])) . '</h4>';
            } elseif (preg_match('/^\s*[-*+]\s+(.+)$/u', $line, $m)) {
                $flush();
                if (!$list) {
                    $out .= '<ul>';
                    $list = true;
                }
                $out .= '<li>' . self::inline(trim($m[1])) . '</li>';
            } else {
                $close();
                $para[] = trim($line);
            }
        }
        if ($code !== null) {
            $out .= '<pre><code>' . self::esc(implode("\n", $code)) . '</code></pre>';
        }
        $flush();
        $close();
        return $out;
    }
}

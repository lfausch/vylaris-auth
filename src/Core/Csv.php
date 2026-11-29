<?php
declare(strict_types=1);

namespace Vylaris\Core;

/** CSV-Ausgabe (Excel-tauglich: UTF-8 mit BOM, Semikolon) mit Schutz vor Formel-Injection. */
final class Csv
{
    /** @param list<string> $header @param iterable<list<scalar|null>> $rows */
    public static function build(array $header, iterable $rows): string
    {
        $out = "\xEF\xBB\xBF" . self::line($header);
        foreach ($rows as $r) {
            $out .= self::line($r);
        }
        return $out;
    }

    public static function cell(mixed $v): string
    {
        $s = (string) ($v ?? '');
        // Zellen, die mit = + - @ Tab oder CR beginnen, würde eine Tabellenkalkulation als Formel auswerten.
        if ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false) {
            $s = "'" . $s;
        }
        return '"' . str_replace('"', '""', $s) . '"';
    }

    /** @param list<scalar|null> $cells */
    private static function line(array $cells): string
    {
        return implode(';', array_map([self::class, 'cell'], $cells)) . "\r\n";
    }

    public static function response(string $filename, string $body): Response
    {
        return new Response(200, $body, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

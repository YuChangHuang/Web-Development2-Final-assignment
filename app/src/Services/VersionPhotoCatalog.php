<?php

namespace App\Services;

/**
 * Side photos of specific stock versions (data/version_photos.csv).
 *
 * The CSV is the source of truth: one or more photos per build_key, with the
 * brand page they came from. is_display = 1 is the photo the site shows.
 * A version with no row falls back to the model photo.
 */
class VersionPhotoCatalog
{
    /** @var list<array<string, string>>|null */
    private static ?array $rows = null;

    /** @var array<string, array<string, string>>|null build_key => display row */
    private static ?array $display = null;

    /** @return list<array<string, string>> */
    public static function rows(): array
    {
        self::load();
        return self::$rows;
    }

    /** The photo to show for this stock version, or null when it has none. */
    public static function displayFor(string $buildKey): ?array
    {
        self::load();
        return self::$display[$buildKey] ?? null;
    }

    private static function load(): void
    {
        if (self::$rows !== null) {
            return;
        }
        $path = dirname(__DIR__, 2) . '/database/data/version_photos.csv';
        $fh = fopen($path, 'r');
        if ($fh === false) {
            self::$rows = [];
            self::$display = [];
            return;
        }
        $head = fgetcsv($fh, escape: '');
        $rows = [];
        $display = [];
        if (is_array($head)) {
            while (($line = fgetcsv($fh, escape: '')) !== false) {
                if (count($line) < count($head)) {
                    continue;
                }
                $row = array_combine($head, array_slice($line, 0, count($head)));
                if (!is_array($row) || ($row['build_key'] ?? '') === '') {
                    continue;
                }
                $rows[] = $row;
                if (($row['is_display'] ?? '') === '1' && !isset($display[$row['build_key']])) {
                    $display[$row['build_key']] = $row;
                }
            }
        }
        fclose($fh);
        self::$rows = $rows;
        self::$display = $display;
    }
}

<?php

namespace App\Framework;

/**
 * Loads key=value pairs from app/.env when Docker/OS env is missing (e.g. old php container).
 * Does not override non-empty getenv() values.
 */
final class EnvBootstrap
{
    public static function load(): void
    {
        $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        if (!is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $name = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));
            if ($name === '') {
                continue;
            }
            if (
                strlen($value) >= 2
                && (($value[0] === '"' && str_ends_with($value, '"'))
                    || ($value[0] === "'" && str_ends_with($value, "'")))
            ) {
                $value = substr($value, 1, -1);
            }
            $current = getenv($name);
            if ($current !== false && $current !== '') {
                continue;
            }
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
        }
    }
}

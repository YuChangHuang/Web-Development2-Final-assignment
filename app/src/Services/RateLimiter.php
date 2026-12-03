<?php

namespace App\Services;

use App\Config;
use App\Repositories\RateLimitRepository;

/**
 * Fixed-window rate limits per visitor and action, e.g. 10 login attempts per 15 minutes.
 * The visitor is a keyed hash of the IP address (never stored as such), and each row is deleted
 * after its window. If the database is unavailable the request is allowed: limits must never lock
 * everyone out.
 */
class RateLimiter
{
    /** @return bool true when the request is within the limit */
    public static function hit(string $action, int $max, int $windowSeconds, string $extra = ''): bool
    {
        try {
            $repo = new RateLimitRepository();
            if (random_int(1, 100) === 1) {
                $repo->pruneExpired();
            }
            return $repo->hit(self::key($action, $windowSeconds, $extra), $windowSeconds) <= $max;
        } catch (\Throwable $e) {
            error_log('Rate limit check failed: ' . $e->getMessage());
            return true;
        }
    }

    /** Forget the count, e.g. after a successful login. */
    public static function clear(string $action, int $windowSeconds, string $extra = ''): void
    {
        try {
            (new RateLimitRepository())->clear(self::key($action, $windowSeconds, $extra));
        } catch (\Throwable) {
            /* nothing to clear */
        }
    }

    private static function key(string $action, int $windowSeconds, string $extra): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $bucket = intdiv(time(), max(1, $windowSeconds));
        return hash_hmac('sha256', $action . '|' . $ip . '|' . strtolower($extra) . '|' . $bucket, Config::jwtSecret());
    }
}

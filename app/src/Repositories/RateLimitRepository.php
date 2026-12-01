<?php

namespace App\Repositories;

use App\Framework\Repository;

class RateLimitRepository extends Repository
{
    /** Adds one hit to the key's window and returns the hits so far in it. */
    public function hit(string $key, int $windowSeconds): int
    {
        $db = $this->getConnection();
        $db->prepare(
            'INSERT INTO rate_limits (k, hits, expires_at) VALUES (?, 1, NOW() + INTERVAL ? SECOND)
             ON DUPLICATE KEY UPDATE hits = hits + 1'
        )->execute([$key, $windowSeconds]);
        $stmt = $db->prepare('SELECT hits FROM rate_limits WHERE k = ?');
        $stmt->execute([$key]);
        return (int) $stmt->fetchColumn();
    }

    public function clear(string $key): void
    {
        $this->getConnection()->prepare('DELETE FROM rate_limits WHERE k = ?')->execute([$key]);
    }

    public function pruneExpired(): void
    {
        $this->getConnection()->exec('DELETE FROM rate_limits WHERE expires_at < NOW()');
    }
}

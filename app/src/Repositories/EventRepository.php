<?php

namespace App\Repositories;

use App\Framework\Repository;

class EventRepository extends Repository
{
    public function add(string $name, ?string $path, ?string $source, ?string $refHost): void
    {
        $stmt = $this->getConnection()->prepare('INSERT INTO site_events (name, path, source, ref_host) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $path, $source, $refHost]);
    }

    /** @return list<array{day: string, name: string, n: int}> */
    public function dailyCounts(int $days): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT DATE(created_at) AS day, name, COUNT(*) AS n FROM site_events
             WHERE created_at >= (CURRENT_DATE - INTERVAL ? DAY) GROUP BY day, name ORDER BY day'
        );
        $stmt->execute([$days - 1]);
        return array_map(static fn ($r) => ['day' => $r['day'], 'name' => $r['name'], 'n' => (int) $r['n']], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** @return list<array{key: string, n: int}> most common values of one column for one event */
    public function top(string $column, string $name, int $days, int $limit = 10): array
    {
        if (!in_array($column, ['path', 'ref_host', 'source'], true)) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            "SELECT $column AS k, COUNT(*) AS n FROM site_events
             WHERE name = ? AND $column IS NOT NULL AND created_at >= (CURRENT_DATE - INTERVAL ? DAY)
             GROUP BY $column ORDER BY n DESC LIMIT " . max(1, min(50, $limit))
        );
        $stmt->execute([$name, $days - 1]);
        return array_map(static fn ($r) => ['key' => (string) $r['k'], 'n' => (int) $r['n']], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** Affiliate clicks counted by the /go/ redirect itself (works without JavaScript). */
    public function outboundClicks(int $days): int
    {
        $stmt = $this->getConnection()->prepare('SELECT COUNT(*) FROM affiliate_clicks WHERE created_at >= (CURRENT_DATE - INTERVAL ? DAY)');
        $stmt->execute([$days - 1]);
        return (int) $stmt->fetchColumn();
    }

    /** Drop events older than the retention period. */
    public function prune(int $keepDays): void
    {
        $stmt = $this->getConnection()->prepare('DELETE FROM site_events WHERE created_at < (CURRENT_DATE - INTERVAL ? DAY)');
        $stmt->execute([$keepDays]);
    }
}

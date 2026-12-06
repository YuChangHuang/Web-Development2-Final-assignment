<?php

namespace App\Repositories;

use App\Framework\Repository;

/** Stock builds (data/builds.csv): the parts each model ships with, one row per frame size. */
class BikeBuildRepository extends Repository
{
    private const SELECT = 'build_key, brand, model, year, year_to, geometry_year, category, build_name, frame_size, parts_json,
        source_url, unverified, estimated, data_note, checked_on, image_url';

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $stmt = $this->getConnection()->query('SELECT ' . self::SELECT . ' FROM bike_builds ORDER BY brand, model, year, sort_order');
        return array_map([self::class, 'decode'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** @return list<array{brand: string, model: string, build_key: string, build_name: string, year: int, year_to: int}> one row per build */
    public function summaries(): array
    {
        $stmt = $this->getConnection()->query('SELECT brand, model, build_key, MIN(build_name) AS build_name, MIN(year) AS year,
            MAX(COALESCE(year_to, year)) AS year_to, MIN(JSON_VALUE(parts_json, \'$.groupset.model\')) AS groupset,
            MIN(image_url) AS image_url
            FROM bike_builds GROUP BY brand, model, build_key');
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> every build size of one model */
    public function byModel(string $brand, string $model): array
    {
        $stmt = $this->getConnection()->prepare('SELECT ' . self::SELECT . ' FROM bike_builds WHERE brand = :b AND model = :m ORDER BY year DESC, sort_order');
        $stmt->execute([':b' => $brand, ':m' => $model]);
        return array_map([self::class, 'decode'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** @return array<string, mixed>|null */
    public function find(string $buildKey, string $frameSize): ?array
    {
        $stmt = $this->getConnection()->prepare('SELECT ' . self::SELECT . ' FROM bike_builds WHERE build_key = :k AND frame_size = :s');
        $stmt->execute([':k' => $buildKey, ':s' => $frameSize]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::decode($row) : null;
    }

    public static function decode(array $r): array
    {
        $r['parts'] = json_decode((string) $r['parts_json'], true) ?: [];
        unset($r['parts_json']);
        $r['year'] = $r['year'] !== null ? (int) $r['year'] : null;
        $r['year_to'] = isset($r['year_to']) && $r['year_to'] !== null ? (int) $r['year_to'] : null;
        $r['geometry_year'] = $r['geometry_year'] !== null ? (int) $r['geometry_year'] : null;
        $r['unverified'] = array_values(array_filter(explode(';', (string) ($r['unverified'] ?? ''))));
        $r['estimated'] = array_values(array_filter(explode(';', (string) ($r['estimated'] ?? ''))));
        return $r;
    }
}

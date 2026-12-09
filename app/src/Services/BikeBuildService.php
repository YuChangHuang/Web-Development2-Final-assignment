<?php

namespace App\Services;

use App\Models\BikeModel;
use App\Repositories\BikeBuildRepository;

/**
 * Brand → model → year → size → stock build, for the "My bikes" picker, and the parts library
 * (every stem, bar, saddle... that appears in a stock build, with the numbers its brand publishes).
 */
class BikeBuildService
{
    private BikeBuildRepository $builds;
    private BikeService $bikes;

    public function __construct(?BikeBuildRepository $builds = null, ?BikeService $bikes = null)
    {
        $this->builds = $builds ?? new BikeBuildRepository();
        $this->bikes = $bikes ?? new BikeService();
    }

    /** @return array<string, mixed>|null one build size, with the geometry it links to */
    public function find(?string $buildKey, ?string $frameSize): ?array
    {
        if ($buildKey === null || $buildKey === '' || $frameSize === null || $frameSize === '') {
            return null;
        }
        return $this->builds->find($buildKey, $frameSize);
    }

    /** The catalogue bike (geometry) that a build size runs on, if we have that chart. */
    public function geometryFor(array $build): ?BikeModel
    {
        $year = $build['geometry_year'] ?? $build['year'];
        foreach ($this->bikes->findAllByBrandAndModel($build['brand'], $build['model']) as $b) {
            if ((string) $b->frame_size === (string) $build['frame_size'] && ($year === null || self::covers($b, (int) $year))) {
                return $b;
            }
        }
        return null;
    }

    /** A geometry row covers every model year from year to year_to (a frame generation). */
    private static function covers(BikeModel $b, int $year): bool
    {
        $from = (int) $b->year;
        $to = (int) ($b->year_to ?: $b->year);
        return $year >= $from && $year <= $to;
    }

    /** Everything the picker needs, in one response (the data set is small). */
    public function catalogue(): array
    {
        $models = [];
        $key = static fn ($brand, $model) => $brand . '|' . $model;
        $geometry = [];
        foreach ($this->bikes->getAll() as $b) {
            $k = $key($b->brand, $b->model);
            $models[$k] ??= ['brand' => $b->brand, 'model' => $b->model, 'category' => $b->category, 'image_url' => null, 'years' => []];
            if ($models[$k]['image_url'] === null && $b->image_url) {
                $models[$k]['image_url'] = $b->image_url;
            }
            // One frame generation is sold over several model years: offer each of them.
            for ($y = (int) $b->year; $y <= (int) ($b->year_to ?: $b->year); $y++) {
                $models[$k]['years'][$y] ??= ['year' => $y, 'sizes' => [], 'builds' => []];
                if (!isset($geometry[$k][$y][(string) $b->frame_size])) {
                    $models[$k]['years'][$y]['sizes'][] = ['frame_size' => (string) $b->frame_size, 'bike_id' => (int) $b->id];
                    $geometry[$k][$y][(string) $b->frame_size] = (int) $b->id;
                }
            }
        }
        $rows = $this->builds->all();
        foreach ($rows as $r) {
            $k = $key($r['brand'], $r['model']);
            $models[$k] ??= ['brand' => $r['brand'], 'model' => $r['model'], 'category' => $r['category'], 'image_url' => null, 'years' => []];
            for ($y = (int) $r['year']; $y <= (int) ($r['year_to'] ?: $r['year']); $y++) {
                $models[$k]['years'][$y] ??= ['year' => $y, 'sizes' => [], 'builds' => []];
                $yr = &$models[$k]['years'][$y];
                $bikeId = $geometry[$k][$r['geometry_year'] ?? $y][$r['frame_size']] ?? null;
                if (!in_array($r['frame_size'], array_column($yr['sizes'], 'frame_size'), true)) {
                    $yr['sizes'][] = ['frame_size' => $r['frame_size'], 'bike_id' => $bikeId];
                }
                $photo = VersionPhotoCatalog::displayFor($r['build_key']);
                $b = &$yr['builds'][$r['build_key']];
                $b ??= [
                    'build_key' => $r['build_key'], 'build_name' => $r['build_name'], 'year' => $r['year'], 'year_to' => $r['year_to'],
                    'geometry_year' => $r['geometry_year'], 'source_url' => $r['source_url'], 'data_note' => $r['data_note'],
                    'unverified' => $r['unverified'], 'checked_on' => $r['checked_on'], 'sizes' => [],
                    'image_url' => $photo['file'] ?? null,
                    'image_source' => $photo['source_page'] ?? null,
                ];
                $b['sizes'][$r['frame_size']] = ['parts' => $r['parts'], 'bike_id' => $bikeId, 'estimated' => $r['estimated'] ?? []];
                unset($b, $yr);
            }
        }
        $out = [];
        foreach ($models as $m) {
            ksort($m['years']);
            foreach ($m['years'] as &$y) {
                $y['builds'] = array_values($y['builds']);
            }
            unset($y);
            $m['years'] = array_values($m['years']);
            $out[] = $m;
        }
        usort($out, static fn ($a, $b) => [$a['brand'], $a['model']] <=> [$b['brand'], $b['model']]);

        return ['parts_schema' => BikeParts::schema(), 'models' => $out, 'library' => self::library($rows)];
    }

    /**
     * Stock versions of one model, each with its own photo when we have one.
     * image_url is null when the version should fall back to the model photo.
     *
     * @return list<array<string, mixed>>
     */
    public function versionsForModel(string $brand, string $model): array
    {
        $out = [];
        foreach ($this->builds->forModel($brand, $model) as $r) {
            $key = $r['build_key'];
            if (isset($out[$key])) {
                continue;
            }
            $photo = VersionPhotoCatalog::displayFor($key);
            $out[$key] = [
                'build_key' => $key,
                'build_name' => $r['build_name'],
                'year' => $r['year'],
                'year_to' => $r['year_to'],
                'geometry_year' => $r['geometry_year'],
                'image_url' => $photo['file'] ?? null,
                'image_source' => $photo['source_page'] ?? null,
            ];
        }
        return array_values($out);
    }

    /**
     * Parts library: each named part from the stock builds, with the values that are the same on every
     * bike it comes on ("fixed") and the sizes it comes in ("options", e.g. bar widths).
     *
     * @param list<array<string, mixed>> $rows
     */
    public static function library(array $rows): array
    {
        $seen = [];
        foreach ($rows as $r) {
            foreach ($r['parts'] as $part => $fields) {
                $name = $fields['model'] ?? null;
                if ($name === null || in_array($part, ['groupset'], true)) {
                    continue;
                }
                $e = &$seen[$part][$name];
                $e ??= ['part' => $part, 'model' => $name, 'values' => [], 'sources' => [], 'stock_on' => []];
                foreach ($fields as $f => $v) {
                    if ($f !== 'model' && !in_array($part . '.' . $f, $r['unverified'], true) && !in_array($part . '.' . $f, $r['estimated'] ?? [], true)) {
                        $e['values'][$f][] = $v;
                    }
                }
                $e['sources'][$r['source_url']] = true;
                $e['stock_on'][$r['brand'] . ' ' . $r['build_name']] = true;
                unset($e);
            }
        }
        $out = [];
        foreach ($seen as $part => $items) {
            foreach ($items as $e) {
                $fixed = [];
                $options = [];
                foreach ($e['values'] as $f => $vals) {
                    $u = array_values(array_unique($vals, SORT_REGULAR));
                    if (count($u) === 1) {
                        $fixed[$f] = $u[0];
                    } else {
                        sort($u);
                        $options[$f] = $u;
                    }
                }
                $out[] = ['part' => $part, 'model' => $e['model'], 'fixed' => $fixed, 'options' => $options,
                    'sources' => array_keys($e['sources']), 'stock_on' => array_keys($e['stock_on'])];
            }
        }
        usort($out, static fn ($a, $b) => [$a['part'], $a['model']] <=> [$b['part'], $b['model']]);
        return $out;
    }
}

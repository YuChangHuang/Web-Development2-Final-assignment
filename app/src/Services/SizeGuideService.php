<?php

namespace App\Services;

use App\Controllers\SeoController;
use App\Models\BikeModel;

/**
 * Search-friendly pages built from the catalogue and the fit method:
 *  - a size guide per model (/size-guide/{slug}): which size for which height,
 *  - a geometry comparison per pair of models in the same discipline (/compare/{a}-vs-{b}).
 *
 * The height tables assume typical body proportions (inseam 46% of height, arm span = height,
 * sporty riding, medium flexibility). The pages say so and send people to the personal check.
 */
class SizeGuideService
{
    public const HEIGHTS = [155, 160, 165, 170, 175, 180, 185, 190, 195];
    private const INSEAM_RATIO = 0.46;

    private FitAnalysisService $fit;
    /** @var BikeModel[]|null */
    private ?array $all = null;

    public function __construct(private ?BikeService $bikes = null)
    {
        $this->bikes = $bikes ?? new BikeService();
        $this->fit = new FitAnalysisService();
    }

    /**
     * Every model once, in catalogue order.
     *
     * @return list<array{slug: string, brand: string, model: string, category: string, discipline: string, year: ?int, image_url: ?string, sizes: list<BikeModel>}>
     */
    public function models(): array
    {
        $out = [];
        foreach ($this->all() as $b) {
            $slug = SeoController::slug($b->brand . ' ' . $b->model);
            if (!isset($out[$slug])) {
                $out[$slug] = [
                    'slug' => $slug,
                    'brand' => $b->brand,
                    'model' => $b->model,
                    'category' => (string) ($b->category ?? 'road'),
                    'discipline' => FitAnalysisService::discipline($b->category ?? 'road'),
                    'year' => $b->year !== null ? (int) $b->year : null,
                    'image_url' => $b->image_url,
                    'sizes' => [],
                ];
            }
            $out[$slug]['sizes'][] = $b;
        }
        return array_values($out);
    }

    public function findModel(string $slug): ?array
    {
        foreach ($this->models() as $m) {
            if ($m['slug'] === $slug) {
                return $m;
            }
        }
        return null;
    }

    /** Typical rider of this height, as used for the tables. */
    public static function typicalRider(float $heightCm): array
    {
        return FitAnalysisService::rider([
            'height_cm' => $heightCm,
            'inseam_cm' => round($heightCm * self::INSEAM_RATIO, 1),
        ]);
    }

    /**
     * The size guide of one model.
     *
     * @return array<string, mixed>|null
     */
    public function guide(string $slug): ?array
    {
        $m = $this->findModel($slug);
        if ($m === null) {
            return null;
        }
        $name = $m['brand'] . ' ' . $m['model'];
        $rows = [];
        /** @var array<string, list<int>> $heightsBySize */
        $heightsBySize = [];
        $alts = [];
        foreach (self::HEIGHTS as $h) {
            [$pick, $alts[]] = $this->pickWithAlternative($m['sizes'], self::typicalRider($h));
            $rows[] = ['height_cm' => $h] + $pick;
        }
        // Two sizes can score almost the same (e.g. small frames whose stack barely changes). Where that would hand a
        // shorter rider a taller frame than the next height up, give the shorter rider the near-equal alternative.
        for ($i = 1; $i < count($rows); $i++) {
            $prev = $rows[$i - 1];
            $alt = $alts[$i - 1];
            if ($rows[$i]['stack_mm'] !== null && $prev['stack_mm'] !== null && $rows[$i]['stack_mm'] < $prev['stack_mm']
                && $alt !== null && $alt['stack_mm'] !== null && $alt['stack_mm'] <= $rows[$i]['stack_mm']) {
                $rows[$i - 1] = ['height_cm' => $prev['height_cm']] + $alt;
            }
        }
        foreach ($rows as $r) {
            if ($r['size'] !== null && $r['verdict'] !== FitAnalysisService::VERDICT_NOT_RECOMMENDED) {
                $heightsBySize[$r['size']][] = $r['height_cm'];
            }
        }

        $sizes = [];
        foreach ($m['sizes'] as $s) {
            $hs = $heightsBySize[(string) $s->frame_size] ?? [];
            $sizes[] = [
                'id' => (int) $s->id,
                'frame_size' => $s->frame_size,
                'stack_mm' => $s->stack_mm,
                'reach_mm' => $s->reach_mm,
                'head_tube_angle' => $s->head_tube_angle,
                'seat_tube_angle' => $s->seat_tube_angle,
                'wheelbase_mm' => $s->wheelbase_mm,
                // Rough rider height range from the table, ±2 cm around the tested heights.
                'height_from_cm' => $hs ? min($hs) - 2 : null,
                'height_to_cm' => $hs ? max($hs) + 2 : null,
            ];
        }

        $first = $m['sizes'][0];
        $at180 = $this->rowFor($rows, 180);
        $at170 = $this->rowFor($rows, 170);
        $faq = [];
        foreach ([$at170, $at180] as $r) {
            if ($r && $r['size'] !== null) {
                $faq[] = [
                    'q' => sprintf('What size %s for %d cm?', $name, $r['height_cm']),
                    'a' => sprintf(
                        'For a rider of %d cm with average proportions, size %s%s. %s Your inseam and flexibility can move this by a size, so check with your own measurements.',
                        $r['height_cm'],
                        $r['size'],
                        $r['alternative'] ? ' (or ' . $r['alternative'] . ')' : '',
                        $r['reasons'][0] ?? ''
                    ),
                ];
            }
        }
        $faq[] = [
            'q' => sprintf('How do I choose between two sizes of the %s?', $name),
            'a' => 'Take the smaller size if you are less flexible, new to riding or prefer a more upright position, and the larger one if you ride long and low. '
                . 'The smaller frame with a longer stem is usually easier to adjust than a large frame with a very short stem.',
        ];
        $faq[] = [
            'q' => sprintf('Where does the %s geometry come from?', $name),
            'a' => 'From the geometry the brand publishes, copied per size, with the source and the date we checked it on the bike page. Brands sometimes change geometry between model years.',
        ];

        return [
            'slug' => $m['slug'],
            'name' => $name,
            'brand' => $m['brand'],
            'model' => $m['model'],
            'category' => $m['category'],
            'discipline' => $m['discipline'],
            'year' => $m['year'],
            'image_url' => $m['image_url'],
            'bike_id' => (int) $first->id,
            'bike_path' => '/bikes/' . (int) $first->id . '-' . SeoController::slug($first->brand . ' ' . $first->model . ' ' . $first->frame_size),
            'source_url' => $first->source_url,
            'checked_on' => $first->checked_on,
            'assumptions' => 'Inseam 46% of height, arm span equal to height, sporty riding position, medium flexibility.',
            'heights' => $rows,
            'sizes' => $sizes,
            'faq' => $faq,
            'compare_with' => $this->related($m),
        ];
    }

    /**
     * Geometry comparison of two models in the same discipline. $pair is "{slugA}-vs-{slugB}".
     *
     * @return array<string, mixed>|null null when unknown, ['redirect' => canonical pair] when the order is not canonical
     */
    public function comparison(string $pair): ?array
    {
        $models = $this->models();
        foreach ($models as $a) {
            if (!str_starts_with($pair, $a['slug'] . '-vs-')) {
                continue;
            }
            $b = $this->findModel(substr($pair, strlen($a['slug']) + 4));
            if ($b === null || $b['slug'] === $a['slug'] || $b['discipline'] !== $a['discipline']) {
                continue;
            }
            $canonical = self::pairSlug($a['slug'], $b['slug']);
            if ($canonical !== $pair) {
                return ['redirect' => $canonical];
            }
            return $this->buildComparison($a, $b);
        }
        return null;
    }

    /** Alphabetical order, so each pair has one address. */
    public static function pairSlug(string $a, string $b): string
    {
        return strcmp($a, $b) <= 0 ? $a . '-vs-' . $b : $b . '-vs-' . $a;
    }

    /** @return list<string> every canonical pair in the same discipline */
    public function allPairs(): array
    {
        $models = $this->models();
        $out = [];
        foreach ($models as $i => $a) {
            foreach (array_slice($models, $i + 1) as $b) {
                if ($a['discipline'] === $b['discipline']) {
                    $out[] = self::pairSlug($a['slug'], $b['slug']);
                }
            }
        }
        sort($out);
        return $out;
    }

    private function buildComparison(array $a, array $b): array
    {
        $nameA = $a['brand'] . ' ' . $a['model'];
        $nameB = $b['brand'] . ' ' . $b['model'];
        $rows = [];
        foreach (self::HEIGHTS as $h) {
            $rider = self::typicalRider($h);
            $pa = $this->pick($a['sizes'], $rider);
            $pb = $this->pick($b['sizes'], $rider);
            $rows[] = [
                'height_cm' => $h,
                'a' => ['size' => $pa['size'], 'verdict' => $pa['verdict'], 'stack_mm' => $pa['stack_mm'], 'reach_mm' => $pa['reach_mm']],
                'b' => ['size' => $pb['size'], 'verdict' => $pb['verdict'], 'stack_mm' => $pb['stack_mm'], 'reach_mm' => $pb['reach_mm']],
            ];
        }

        // Summary at 178 cm: how the two sizes such a rider would buy differ.
        $rider = self::typicalRider(178);
        $sa = $this->pick($a['sizes'], $rider);
        $sb = $this->pick($b['sizes'], $rider);
        $summary = [];
        if ($sa['stack_mm'] && $sb['stack_mm'] && $sa['reach_mm'] && $sb['reach_mm']) {
            $dStack = (int) $sb['stack_mm'] - (int) $sa['stack_mm'];
            $dReach = (int) $sb['reach_mm'] - (int) $sa['reach_mm'];
            $summary[] = sprintf('For a 178 cm rider: %s size %s against %s size %s.', $nameA, $sa['size'], $nameB, $sb['size'], );
            $summary[] = abs($dStack) < 5
                ? 'The front end is about as tall on both.'
                : sprintf('The %s sits %d mm %s at the front (stack), so it is %s.', $nameB, abs($dStack), $dStack > 0 ? 'higher' : 'lower', $dStack > 0 ? 'more upright' : 'lower and more aggressive');
            $summary[] = abs($dReach) < 5
                ? 'The reach is about the same.'
                : sprintf('The %s is %d mm %s (reach), so you are %s.', $nameB, abs($dReach), $dReach > 0 ? 'longer' : 'shorter', $dReach > 0 ? 'more stretched out' : 'more upright');
        }

        $side = fn (array $m) => [
            'slug' => $m['slug'],
            'name' => $m['brand'] . ' ' . $m['model'],
            'category' => $m['category'],
            'year' => $m['year'],
            'image_url' => $m['image_url'],
            'bike_id' => (int) $m['sizes'][0]->id,
            'size_ids' => array_map(static fn ($s) => (int) $s->id, $m['sizes']),
            'sizes' => array_map(static fn ($s) => [
                'id' => (int) $s->id,
                'frame_size' => $s->frame_size,
                'category' => $s->category,
                'wheel_size' => $s->wheel_size,
                'stack_mm' => $s->stack_mm,
                'reach_mm' => $s->reach_mm,
                'head_tube_angle' => $s->head_tube_angle,
                'seat_tube_angle' => $s->seat_tube_angle,
                'chainstay_length_mm' => $s->chainstay_length_mm,
                'bb_drop_mm' => $s->bb_drop_mm,
                'fork_offset_mm' => $s->fork_offset_mm,
                'wheelbase_mm' => $s->wheelbase_mm,
            ], $m['sizes']),
        ];

        return [
            'pair' => self::pairSlug($a['slug'], $b['slug']),
            'discipline' => $a['discipline'],
            'a' => $side($a),
            'b' => $side($b),
            'compare_ids' => [$sa['id'], $sb['id']],
            'summary' => $summary,
            'heights' => $rows,
            'assumptions' => 'Inseam 46% of height, arm span equal to height, sporty riding position, medium flexibility.',
        ];
    }

    /** Up to 6 other models of the same discipline, as comparison links. */
    private function related(array $m): array
    {
        $out = [];
        foreach ($this->models() as $o) {
            if ($o['slug'] === $m['slug'] || $o['discipline'] !== $m['discipline']) {
                continue;
            }
            $out[] = ['name' => $o['brand'] . ' ' . $o['model'], 'pair' => self::pairSlug($m['slug'], $o['slug']), 'slug' => $o['slug']];
            if (count($out) >= 6) {
                break;
            }
        }
        return $out;
    }

    /** Best size and, when close, the second one, for a rider. */
    private function pick(array $sizes, array $rider): array
    {
        return $this->pickWithAlternative($sizes, $rider)[0];
    }

    /** The best size as a table row, plus the alternative size as a row of its own (null when there is none). */
    private function pickWithAlternative(array $sizes, array $rider): array
    {
        $ranked = $this->fit->rankModels($sizes, $rider, 2);
        $best = $ranked[0] ?? null;
        $alt = $ranked[1] ?? null;
        $row = static fn (?array $r, ?array $other): array => [
            'id' => $r ? (int) $r['bike']->id : null,
            'size' => $r ? (string) $r['bike']->frame_size : null,
            'alternative' => $other ? (string) $other['bike']->frame_size : null,
            'verdict' => $r ? $r['fit']['verdict'] : FitAnalysisService::VERDICT_UNKNOWN,
            'reasons' => $r ? $r['fit']['reasons'] : [],
            'stack_mm' => $r ? $r['bike']->stack_mm : null,
            'reach_mm' => $r ? $r['bike']->reach_mm : null,
        ];
        return [$row($best, $alt), $alt ? $row($alt, $best) : null];
    }

    private function rowFor(array $rows, int $h): ?array
    {
        foreach ($rows as $r) {
            if ($r['height_cm'] === $h) {
                return $r;
            }
        }
        return null;
    }

    /** @return BikeModel[] */
    private function all(): array
    {
        return $this->all ??= $this->bikes->getAll();
    }
}

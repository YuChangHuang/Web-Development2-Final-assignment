<?php
/**
 * Checks for the size guide and model comparison pages. Run from the repo root:
 *     php app/tests/SizeGuideTest.php
 * No database needed: the catalogue comes from database/data/bikes.csv.
 */
require __DIR__ . '/bootstrap.php';

use App\Services\BikeService;
use App\Services\FitAnalysisService;
use App\Services\SizeGuideService;

$catalogue = load_catalogue();
$stub = new class ($catalogue) extends BikeService {
    public function __construct(private array $rows)
    {
    }

    public function getAll(): array
    {
        return $this->rows;
    }
};
$svc = new SizeGuideService($stub);
$failures = [];
$check = static function (bool $ok, string $msg) use (&$failures): void {
    if (!$ok) {
        $failures[] = $msg;
    }
};

$models = $svc->models();
$check(count($models) === count(array_unique(array_map(static fn ($b) => $b->brand . '|' . $b->model, $catalogue))), 'one entry per model');

foreach ($models as $m) {
    $g = $svc->guide($m['slug']);
    $check($g !== null, "guide exists for {$m['slug']}");
    $check(count($g['heights']) === count(SizeGuideService::HEIGHTS), "a row per height for {$m['slug']}");
    $check(count($g['faq']) >= 2, "FAQ for {$m['slug']}");
    // Taller riders never get a smaller frame (by stack) than shorter riders.
    $prevStack = 0;
    foreach ($g['heights'] as $r) {
        if ($r['stack_mm'] === null) {
            continue;
        }
        $check($r['stack_mm'] >= $prevStack, "{$m['slug']}: size does not shrink at {$r['height_cm']} cm");
        $prevStack = $r['stack_mm'];
    }
    foreach ($g['compare_with'] as $c) {
        $check($svc->comparison($c['pair']) !== null && !isset($svc->comparison($c['pair'])['redirect']), "{$c['pair']} resolves");
    }
}
$check($svc->guide('no-such-bike') === null, 'unknown guide is null');

// Pairs: alphabetical canonical order, the other order redirects, other disciplines do not mix.
$pairs = $svc->allPairs();
$check(count($pairs) === count(array_unique($pairs)), 'pairs are unique');
$first = $pairs[0];
[$a, $b] = explode('-vs-', $first, 2);
$check(strcmp($a, $b) < 0, 'pair slug is alphabetical');
$rev = $svc->comparison($b . '-vs-' . $a);
$check(($rev['redirect'] ?? null) === $first, 'reversed pair redirects to the canonical one');
$road = array_values(array_filter($models, static fn ($m) => $m['discipline'] === 'road'))[0];
$mtb = array_values(array_filter($models, static fn ($m) => $m['discipline'] === 'mtb'))[0] ?? null;
if ($mtb) {
    $check($svc->comparison(SizeGuideService::pairSlug($road['slug'], $mtb['slug'])) === null, 'road vs mountain is not a page');
}
$c = $svc->comparison($first);
$check(count($c['summary']) === 3 && count($c['compare_ids']) === 2, 'comparison has a summary and two sizes');

// Typical rider: inseam 46% of height.
$rider = SizeGuideService::typicalRider(180);
$check(abs($rider['inseam_cm'] - 82.8) < 0.01 && $rider['riding_style'] === 'sport', 'typical rider proportions');
$check(FitAnalysisService::discipline('aero') === 'road', 'aero bikes are road bikes');

if ($failures) {
    fwrite(STDERR, "FAILED:\n - " . implode("\n - ", array_slice($failures, 0, 30)) . "\n");
    exit(1);
}
echo 'Size guide: ' . count($models) . ' guides and ' . count($pairs) . " comparisons OK\n";

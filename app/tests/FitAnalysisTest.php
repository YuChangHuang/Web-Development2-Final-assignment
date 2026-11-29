<?php
/**
 * Checks for the bike fit method. Run from the repo root:
 *     php app/tests/FitAnalysisTest.php
 * Exits non-zero on failure. No database or Composer install needed.
 */
require __DIR__ . '/bootstrap.php';

use App\Services\FitAnalysisService;

$svc = new FitAnalysisService();
$catalogue = load_catalogue();
$models = [];
foreach ($catalogue as $b) {
    $models[$b->brand . '|' . $b->model][] = $b;
}
$failures = [];
$check = static function (bool $ok, string $msg) use (&$failures): void {
    if (!$ok) {
        $failures[] = $msg;
    }
};

// 1. Agreement with the brands' own size advice (see reference_sizes.php).
$ref = require __DIR__ . '/reference_sizes.php';
$total = $exact = $withinOne = 0;
foreach ($ref as $key => $rows) {
    $labels = array_map(static fn ($b) => $b->frame_size, $models[$key]);
    foreach ($rows as $height => $accepted) {
        $best = $svc->bestSize($models[$key], rider_for_height($height));
        $got = $best['bike']->frame_size;
        $i = array_search($got, $labels, true);
        $distance = min(array_map(static fn ($a) => abs(array_search($a, $labels, true) - $i), $accepted));
        $total++;
        $exact += $distance === 0 ? 1 : 0;
        $withinOne += $distance <= 1 ? 1 : 0;
    }
}
printf("Brand size advice: %d/%d exact (%.0f%%), %d within one size\n", $exact, $total, 100 * $exact / $total, $withinOne);
$check($exact / $total >= 0.75, 'fewer than 75% of suggested sizes match the brand size advice');
$check($withinOne / $total >= 0.97, 'more than 3% of suggested sizes are two or more sizes off');

// 2. Taller riders never get a smaller size of the same model.
// Skipped once no size fits at all: then the page says "not recommended" and the size is moot.
foreach ($models as $key => $sizes) {
    $labels = array_map(static fn ($b) => $b->frame_size, $sizes);
    $last = -1;
    for ($h = 155; $h <= 200; $h += 5) {
        $best = $svc->bestSize($sizes, rider_for_height($h));
        if ($best['fit']['verdict'] === FitAnalysisService::VERDICT_NOT_RECOMMENDED) {
            continue;
        }
        $i = array_search($best['bike']->frame_size, $labels, true);
        $check($i >= $last, "$key: a {$h} cm rider gets a smaller size than a shorter rider");
        $last = max($last, $i);
    }
}

// 3. Scores spread out: the right size scores clearly higher than a size that is far off.
$tarmac = $models['Specialized|Tarmac SL8'];
$rider180 = rider_for_height(180);
$fit56 = $svc->evaluate($tarmac[4], $rider180); // 56
$fit44 = $svc->evaluate($tarmac[0], $rider180); // 44
$check($fit56['verdict'] === FitAnalysisService::VERDICT_RECOMMENDED, 'Tarmac 56 is not recommended for a 180 cm rider');
$check($fit44['verdict'] === FitAnalysisService::VERDICT_NOT_RECOMMENDED, 'Tarmac 44 is not rejected for a 180 cm rider');
$check($fit56['score'] - $fit44['score'] >= 40, 'Tarmac 56 and 44 score too close for a 180 cm rider');

// 4. A recommended size needs an ordinary stem and spacer stack.
foreach ([165, 175, 185] as $h) {
    foreach ($svc->rankModels($catalogue, rider_for_height($h), 1) as $row) {
        if ($row['fit']['verdict'] !== FitAnalysisService::VERDICT_RECOMMENDED) {
            continue;
        }
        $d = $row['fit']['discipline'];
        [$min, $max] = $d === 'mtb' ? [35, 60] : ($d === 'gravel' ? [70, 110] : [90, 120]);
        $check($row['fit']['stem_mm'] >= $min && $row['fit']['stem_mm'] <= $max,
            "{$row['bike']->brand} {$row['bike']->model} {$row['bike']->frame_size}: recommended with an unusual stem");
    }
}

// 5. Riding style: a comfort rider never gets a longer, lower setup than a race rider.
$race = $svc->target(rider_for_height(178, 'race'), 'road');
$comfort = $svc->target(rider_for_height(178, 'comfort'), 'road');
$check($comfort['drop_mm'] < $race['drop_mm'] && $comfort['saddle_to_bar_mm'] < $race['saddle_to_bar_mm'],
    'comfort style is not more upright than race style');

// 6. A size without stack/reach is reported as unknown, never scored as 0.
$blank = clone $tarmac[0];
$blank->stack_mm = null;
$check($svc->evaluate($blank, $rider180)['verdict'] === FitAnalysisService::VERDICT_UNKNOWN, 'missing geometry is scored');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "All fit checks passed.\n";

<?php
/**
 * Checks for the bike fit method. Run from the repo root:
 *     php app/tests/FitAnalysisTest.php
 * Exits non-zero on failure. No database or Composer install needed.
 */
require __DIR__ . '/bootstrap.php';

use App\Services\FitAnalysisService;
use App\Services\RiderModel;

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
$misses = [];
foreach ($ref as $key => $rows) {
    $labels = array_map(static fn ($b) => $b->frame_size, $models[$key]);
    foreach ($rows as $height => $accepted) {
        $best = $svc->bestSize($models[$key], rider_for_height($height));
        $got = $best['bike']->frame_size;
        $i = array_search($got, $labels, true);
        $distance = min(array_map(static fn ($a) => abs(array_search($a, $labels, true) - $i), $accepted));
        $total++;
        if ($distance > 0) {
            // Explain each mismatch: which way it is off and what the suggested setup looks like.
            $dir = array_search($accepted[0], $labels, true) > $i ? 'smaller' : 'larger';
            $misses[] = sprintf('%s, %d cm: suggests %s (%s than the brand\'s %s) with a %d mm stem and %d mm spacers, %d mm from target',
                $key, $height, $got, $dir, implode(' or ', $accepted), $best['fit']['stem_mm'], $best['fit']['spacers_mm'], $best['fit']['miss_mm']);
        }
        $exact += $distance === 0 ? 1 : 0;
        $withinOne += $distance <= 1 ? 1 : 0;
    }
}
printf("Brand size advice: %d/%d exact (%.0f%%), %d within one size\n", $exact, $total, 100 * $exact / $total, $withinOne);
if ($misses && in_array('-v', $argv, true)) {
    echo "Sizes that differ from the brand's advice (each is one size off; brands disagree among themselves\n"
        . "by about that much, and their charts go by height only):\n - " . implode("\n - ", $misses) . "\n";
}
$check($exact / $total >= 0.85, 'fewer than 85% of suggested sizes match the brand size advice');
$check($withinOne / $total >= 0.97, 'more than 3% of suggested sizes are two or more sizes off');

// 2. Taller riders never get a smaller size of the same model.
// Skipped once no size fits at all: then the page says "not recommended" and the size is moot.
foreach ($models as $key => $sizes) {
    $labels = array_map(static fn ($b) => $b->frame_size, $sizes);
    $last = -1;
    for ($h = 150; $h <= 200; $h += 5) {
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
        [$min, $max] = FitAnalysisService::normalStems($d, $h);
        $check($row['fit']['stem_mm'] >= $min && $row['fit']['stem_mm'] <= $max,
            "{$row['bike']->brand} {$row['bike']->model} {$row['bike']->frame_size}: recommended with an unusual stem");
    }
}

// 5. Riding style: a comfort rider never gets a longer, lower setup than a race rider.
$race = $svc->target(rider_for_height(178, 'race'), 'road');
$comfort = $svc->target(rider_for_height(178, 'comfort'), 'road');
$check($comfort['drop_mm'] < $race['drop_mm'] && $comfort['saddle_to_bar_mm'] < $race['saddle_to_bar_mm'],
    'comfort style is not more upright than race style');

// 6. The whole height range gets an answer: 150 cm and 200 cm riders still find bikes that fit.
foreach ([150, 200] as $h) {
    $rows = $svc->rankModels($catalogue, rider_for_height($h), 1);
    $good = array_filter($rows, static fn ($r) => $r['fit']['verdict'] !== FitAnalysisService::VERDICT_NOT_RECOMMENDED);
    $check(count($good) >= 5, "fewer than 5 models fit a {$h} cm rider");
}

// 7. Experience and pain make the position more upright, never longer or lower.
$base = $svc->target(rider_for_height(178), 'road');
$newRider = rider_for_height(178);
$newRider['experience'] = 'new';
$sore = FitAnalysisService::rider(['height_cm' => 178, 'inseam_cm' => 83.7, 'pain' => 'back,hands']);
foreach (['new rider' => $svc->target($newRider, 'road'), 'back pain' => $svc->target($sore, 'road')] as $label => $t) {
    $check($t['drop_mm'] < $base['drop_mm'] && $t['saddle_to_bar_mm'] < $base['saddle_to_bar_mm'], "$label is not more upright");
}
$check(FitAnalysisService::painList('knees, nonsense,back') === ['back', 'knees'], 'pain list is not cleaned');
$check(count(FitAnalysisService::riderTips($sore)) === 3, 'pain tips missing');

// 8. Crank length grows with inseam and stays short enough on mountain bikes.
$last = 0.0;
foreach ([150, 165, 180, 195] as $h) {
    $c = FitAnalysisService::crankLength(rider_for_height($h), 'road');
    $check($c >= $last && $c >= 155 && $c <= 175, "crank length for {$h} cm is off ({$c})");
    $last = $c;
}
$check(FitAnalysisService::crankLength(rider_for_height(195), 'mtb') <= 170, 'mountain bike crank too long');

// 9. A size without stack/reach is reported as unknown, never scored as 0.
$blank = clone $tarmac[0];
$blank->stack_mm = null;
$check($svc->evaluate($blank, $rider180)['verdict'] === FitAnalysisService::VERDICT_UNKNOWN, 'missing geometry is scored');

// 10. Saddle height from the knee-angle model.
$hs = ['height_cm' => 180.7, 'inseam_cm' => round(0.47 * 180.7, 1), 'flexibility' => 'medium', 'experience' => 'some'];
$leg = RiderModel::saddleHeight($hs, 172.5, 74.0);
// Holliday & Swart (2021): saddle height + crank 942.8 mm for their average rider at 36° knee flexion.
$check(abs($leg['saddle_height_mm'] + 172.5 - 942.8) <= 5, 'leg model is off the study average (' . round($leg['saddle_height_mm']) . ' mm)');
$check(abs($leg['knee_flexion_deg'] - 36) < 0.5 && abs($leg['ankle_deg'] - 116) < 1, 'leg model misses its target angles');
// Longer cranks lower the saddle by about the same amount; a stiffer rider gets a lower saddle.
$short = RiderModel::saddleHeight($hs, 165.0, 74.0)['saddle_height_mm'];
$long = RiderModel::saddleHeight($hs, 175.0, 74.0)['saddle_height_mm'];
$check($short - $long > 6 && $short - $long < 14, 'crank length does not move the saddle as expected');
$stiff = RiderModel::saddleHeight(['flexibility' => 'low'] + $hs, 172.5, 74.0)['saddle_height_mm'];
$check($stiff < $leg['saddle_height_mm'], 'low flexibility does not lower the saddle');
// Stays close to the established inseam methods for average proportions (LeMond 0.883, 109% to the pedal).
foreach ([160, 175, 190] as $h) {
    $r = rider_for_height($h);
    $sh = $svc->target($r, 'road')['saddle_height_mm'];
    $ratio = $sh / ($r['inseam_cm'] * 10);
    $check($ratio > 0.86 && $ratio < 0.94, "saddle height for {$h} cm is far from the inseam methods ({$ratio})");
}

// Body measurements v3. Average torso and arms change nothing; long ones lengthen the reach, capped at 6%.
$base = rider_for_height(180);
$avg = FitAnalysisService::rider(array_merge($base, ['sternum_height_cm' => 180 * 0.815, 'arm_length_cm' => 180 * 0.385]));
$check(abs(FitAnalysisService::proportionFactor($avg) - 1.0) < 0.01, 'average torso and arms move the reach');
$long = FitAnalysisService::rider(array_merge($base, ['sternum_height_cm' => 155, 'arm_length_cm' => 78]));
$check(abs(FitAnalysisService::proportionFactor($long) - 1.06) < 0.001, 'long torso and arms are not capped at +6%');
$check($svc->target($long, 'road')['bar_x_mm'] > $svc->target(FitAnalysisService::rider($base), 'road')['bar_x_mm'] + 20, 'long torso and arms do not move the bar forward');
// The toe-touch test replaces the self-rated flexibility; a weak plank eases the drop.
$check(FitAnalysisService::rider(array_merge($base, ['flexibility' => 'high', 'toe_touch' => 'gt20']))['flexibility'] === 'low', 'toe touch does not set flexibility');
$weak = FitAnalysisService::rider(array_merge($base, ['plank' => 'lt30']));
$check($svc->target($weak, 'road')['drop_mm'] < $svc->target(FitAnalysisService::rider($base), 'road')['drop_mm'], 'weak plank does not ease the drop');
// A longer measured thigh (same inseam) moves the knee angle, so the saddle height changes a little, within limits.
$avgThigh = RiderModel::saddleHeight($hs + ['thigh_length_cm' => $hs['height_cm'] * 0.35], 172.5, 74.0)['saddle_height_mm'];
$check(abs($avgThigh - $leg['saddle_height_mm']) < 3, 'average thigh changes the saddle height');
$longThigh = RiderModel::saddleHeight($hs + ['thigh_length_cm' => 70], 172.5, 74.0)['saddle_height_mm'];
$check(abs($longThigh - $leg['saddle_height_mm']) < 25, 'measured thigh moves the saddle too far');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "All fit checks passed.\n";

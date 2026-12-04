<?php
/**
 * Checks for the part-by-part check of a rider's own bike (the sizing report). Run from the repo root:
 *     php app/tests/BikeSetupAuditTest.php
 */
require __DIR__ . '/bootstrap.php';

use App\Services\BikeSetupAudit;
use App\Services\FitAnalysisService;

$failures = [];
$check = static function (bool $ok, string $msg) use (&$failures): void {
    if (!$ok) {
        $failures[] = $msg;
    }
};
$catalogue = load_catalogue();
$sizes = array_values(array_filter($catalogue, static fn ($b) => $b->model === 'Domane SL Gen 3-4'));
$size = static fn (string $s) => array_values(array_filter($sizes, static fn ($b) => $b->frame_size === $s))[0];
$byKey = static fn (array $a) => array_column(array_merge([$a['frame']], $a['items']), null, 'key');
$audit = new BikeSetupAudit();
$fit = new FitAnalysisService();

$rider = FitAnalysisService::rider(['height_cm' => 178, 'inseam_cm' => 83, 'shoulder_width_cm' => 39,
    'riding_style' => 'sport', 'flexibility' => 'medium', 'experience' => 'some', 'pain' => ['back']]);

// 1. The sample report: saddle low, bar too wide, long cranks.
$a = $audit->audit($size('56'), ['stem_mm' => 110, 'stem_angle_deg' => -6, 'spacers_mm' => 25, 'bar_width_mm' => 420,
    'crank_mm' => 175, 'saddle_height_mm' => 735, 'saddle_setback_mm' => 55, 'cockpit' => 'separate'], $rider, $sizes);
$k = $byKey($a);
$check($k['frame']['status'] === 'keep', 'size 56 should be kept for a 178 cm rider');
$check($k['saddle_height']['status'] === 'adjust' && str_starts_with($k['saddle_height']['headline'], 'Raise'), 'a low saddle should be raised');
$check($k['bar_width']['status'] === 'replace' && $k['bar_width']['target'] === '40 cm', '42 cm bars on 39 cm shoulders should become 40 cm');
$check($k['crank']['status'] === 'later' && $k['crank']['target'] === '170 mm', '175 mm cranks on an 83 cm inseam: 170 mm at the next upgrade');
$check($a['assumptions'] === [], 'nothing should be assumed when every number is given');
foreach ($a['shopping'] as $p) {
    $check(str_starts_with($p['url'], '/go/part?part='), 'shop links go through /go/part');
}

// 2. A bike set up exactly as the method says: everything is kept.
$bike = $size('54');
$f = $fit->evaluate($bike, $rider);
$t = $fit->target($rider, 'road', FitAnalysisService::seatAngleFor($bike), 170.0);
$a = $audit->audit($bike, ['stem_mm' => $f['stem_mm'], 'stem_angle_deg' => -6, 'spacers_mm' => $f['spacers_mm'],
    'bar_width_mm' => $f['bar_width_mm'], 'crank_mm' => 170, 'saddle_height_mm' => $t['saddle_height_mm'],
    'saddle_setback_mm' => $t['saddle_setback_mm']], $rider, $sizes);
foreach ($byKey($a) as $key => $item) {
    $check($item['status'] === 'keep', "ideal setup: $key should be keep, got {$item['status']} ({$item['headline']})");
}
$check($a['shopping'] === [], 'ideal setup: nothing to buy');

// 3. Wrong frame: a 160 cm rider on a size 62.
$small = FitAnalysisService::rider(['height_cm' => 160, 'inseam_cm' => 73, 'shoulder_width_cm' => 36]);
$a = $audit->audit($size('62'), ['stem_mm' => 110], $small, $sizes);
$check($a['frame']['status'] === 'replace', 'a 62 is the wrong size for a 160 cm rider');
$check($a['frame']['target'] !== '62' && $a['frame']['better_size_bike_id'] !== null, 'a smaller size of the same model is named');

// 4. Spacers can be moved for free: same stem, too many spacers.
$f = $fit->evaluate($size('56'), $rider);
$a = $audit->audit($size('56'), ['stem_mm' => $f['stem_mm'], 'stem_angle_deg' => -6, 'spacers_mm' => $f['spacers_mm'] + 25], $rider, $sizes);
$stem = $byKey($a)['stem'];
$check($stem['status'] === 'adjust', 'too many spacers under a right-length stem: free adjustment, got ' . $stem['status']);
$check(str_contains($stem['headline'], 'spacers'), 'the advice moves spacers');

// 5. A cut steerer: spacers cannot be added above what is there.
$a = $audit->audit($size('54'), ['stem_mm' => 100, 'stem_angle_deg' => -6, 'spacers_mm' => 0], $rider, $sizes);
preg_match('/(\d+) mm spacers$/', $byKey($a)['stem']['target'], $m);
$check((int) ($m[1] ?? 99) === 0, 'with 0 mm of spacers the target cannot add spacers');

// 5b. Spacers not given: a free move never uses more than the assumed 20 mm.
foreach (['54', '56', '58', '60', '62'] as $sz) {
    foreach ([70, 90, 110, 130] as $len) {
        $a = $audit->audit($size($sz), ['stem_mm' => $len], $rider, $sizes);
        $stem = $byKey($a)['stem'];
        preg_match('/(\d+) mm spacers$/', $stem['target'], $m);
        $check(!str_contains($stem['headline'], '-') && (int) ($m[1] ?? 0) <= 20,
            "unknown spacers on $sz with $len mm stem: {$stem['headline']} / {$stem['target']}");
    }
}

// 6. Knee pain and long cranks: change now, and the saddle goes up with shorter cranks.
$knees = FitAnalysisService::rider(['height_cm' => 178, 'inseam_cm' => 83, 'pain' => ['knees']]);
$a = $audit->audit($size('56'), ['crank_mm' => 175], $knees, $sizes);
$c = $byKey($a)['crank'];
$check($c['status'] === 'replace' && $c['target'] === '165 mm', 'knee pain: 165 mm cranks now');
$check((bool) preg_grep('/raise the saddle by about \d+ mm/', $c['why']), 'shorter cranks raise the saddle');

// 7. Missing numbers: ask for them, and say what was assumed.
$a = $audit->audit($size('56'), ['stem_mm' => 100], $rider, $sizes);
$k = $byKey($a);
$check($k['saddle_height']['status'] === 'check' && $k['crank']['status'] === 'check', 'missing values become "measure it"');
$check(count($a['assumptions']) === 3, 'crank, stem angle and spacers are listed as assumed');

// 8. No geometry: no report.
$none = clone $size('56');
$none->stack_mm = null;
$check($audit->audit($none, [], $rider) === null, 'a frame without stack and reach cannot be checked');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "All bike setup checks passed.\n";

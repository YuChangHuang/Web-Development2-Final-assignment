<?php
/** Run: php app/tests/VideoFitAdviceTest.php */
require __DIR__ . '/bootstrap.php';

use App\Services\VideoFitAdvice as A;

$failures = [];
$check = static function (bool $ok, string $what) use (&$failures): void {
    if (!$ok) {
        $failures[] = $what;
    }
};
$rider = rider_for_height(178);
$result = static fn (float $knee, float $trunk = 44) => [
    'mode' => 'markerless',
    'angles' => [
        'knee' => ['bottom' => ['median' => $knee]],
        'trunk' => ['all' => ['median' => $trunk]],
        'hip' => ['closed' => ['median' => 52]],
        'elbow' => ['all' => ['median' => 20]],
        'shoulder' => ['all' => ['median' => 88]],
        'ankle' => ['bottom' => ['median' => 105]],
    ],
    'positions' => ['saddle_height_mm' => 735, 'hip_behind_bb_mm' => 205],
    'quality' => ['ok' => true, 'issues' => []],
];

$mmPerDeg = A::mmPerDegree($rider, 172.5, 73.5);
$check($mmPerDeg > 1.0 && $mmPerDeg < 3.5, "mm per degree of knee angle out of range: $mmPerDeg");

$ok = A::advise($result(35), $rider, 172.5, 73.5, true);
$check($ok['items'][0]['status'] === 'ok', 'knee 35° should be fine');
$check(count($ok['items']) === 6, 'full advice should list 6 joints');
$check($ok['measured']['saddle_setback_mm'] === 65, 'setback from the hip position');

$low = A::advise($result(46), $rider, 172.5, 73.5, true)['items'][0];
$check($low['status'] === 'adjust' && $low['change_mm'] > 0 && $low['change_mm'] <= 10, 'knee 46° should raise the saddle by up to 10 mm, got ' . json_encode($low));
$high = A::advise($result(24), $rider, 172.5, 73.5, true)['items'][0];
$check($high['change_mm'] < 0, 'knee 24° should lower the saddle');

$free = A::advise($result(46, 25), $rider, 172.5, 73.5, false);
$check(count($free['items']) === 1 && $free['locked'] && $free['measured'] === [], 'free check shows the knee only');

$trunk = A::advise($result(35, 28), $rider, 172.5, 73.5, true)['items'][1];
$check($trunk['key'] === 'trunk' && $trunk['change_mm'] > 0, 'a flat back for a sport rider should raise the bar');

// a bike typed in by hand: plausible values kept, the rest dropped so the defaults apply
$m = \App\Controllers\Api\VideoChecksApiController::manualBike(['crank_mm' => '170', 'seat_angle_deg' => 74.25, 'name' => ' <b>Road</b> ']);
$check($m === ['crank_mm' => 170.0, 'seat_angle_deg' => 74.3, 'name' => 'Road'], 'manual bike kept ' . json_encode($m));
$m = \App\Controllers\Api\VideoChecksApiController::manualBike(['crank_mm' => 300, 'seat_angle_deg' => 50]);
$check($m === [], 'implausible manual values should be dropped, got ' . json_encode($m));
$check(\App\Controllers\Api\VideoChecksApiController::manualBike('x') === null, 'no manual bike when none is sent');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "All video advice checks passed (" . round($mmPerDeg, 2) . " mm per degree).\n";

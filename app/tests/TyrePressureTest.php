<?php
/**
 * Checks for the tyre pressure calculator. Run from the repo root:
 *     php app/tests/TyrePressureTest.php
 * Exits non-zero on failure.
 */
require __DIR__ . '/bootstrap.php';

use App\Services\TyrePressureCalculator;

$calc = new TyrePressureCalculator();
$failures = [];
$check = static function (bool $ok, string $what) use (&$failures): void {
    if (!$ok) {
        $failures[] = $what;
    }
};
$p = static fn (array $in) => $calc->calculate($in + ['rider_weight_kg' => 75, 'tyre_width_mm' => 28]);
$between = static fn (float $v, float $lo, float $hi) => $v >= $lo && $v <= $hi;

// 1. Ballpark against published guides (75 kg rider, tubeless unless noted).
$road28 = $p([]);
$check($between($road28['rear_bar'], 4.2, 4.9) && $between($road28['front_bar'], 4.0, 4.7), "road 28 mm: {$road28['front_bar']}/{$road28['rear_bar']} bar");
$road25tube = $p(['tyre_width_mm' => 25, 'tubeless' => false]);
$check($between($road25tube['rear_bar'], 5.0, 6.0), "road 25 mm with tubes: {$road25tube['rear_bar']} bar");
$gravel = $p(['bike_type' => 'gravel', 'tyre_width_mm' => 40]);
$check($between($gravel['rear_bar'], 1.9, 2.6), "gravel 40 mm: {$gravel['rear_bar']} bar");
$mtb = $p(['bike_type' => 'mtb', 'tyre_width_mm' => 61, 'rider_weight_kg' => 80]);
$check($between($mtb['rear_bar'], 1.4, 1.9) && $between($mtb['front_bar'], 1.3, 1.8), "MTB 2.4 in: {$mtb['front_bar']}/{$mtb['rear_bar']} bar");
$check($mtb['rear_psi'] < 30, 'MTB pressure must not be pushed up by an old 40 psi floor');

// 2. Rear always gets more than the front.
foreach ([$road28, $road25tube, $gravel, $mtb] as $r) {
    $check($r['rear_bar'] > $r['front_bar'], "rear not above front for {$r['bike_type']} {$r['tyre_width_mm']} mm");
}

// 3. Direction of every input.
$check($p(['rider_weight_kg' => 95])['rear_bar'] > $road28['rear_bar'], 'heavier rider should need more');
$check($p(['luggage_kg' => 10])['rear_bar'] > $road28['rear_bar'], 'luggage should need more');
$check($p(['tyre_width_mm' => 32])['rear_bar'] < $road28['rear_bar'], 'wider tyre should need less');
$check($p(['rim_internal_mm' => 25])['rear_bar'] < $p(['rim_internal_mm' => 17])['rear_bar'], 'wider rim should need less');
$check($p(['surface' => 'rough'])['rear_bar'] < $road28['rear_bar'], 'rough road should need less');
$check($p(['wet' => true])['rear_bar'] < $road28['rear_bar'], 'wet should need less');
$check($p(['tubeless' => false])['rear_bar'] > $road28['rear_bar'], 'inner tubes should need more');

// 4. Hookless limit.
$heavy = $p(['rider_weight_kg' => 110, 'tyre_width_mm' => 25, 'hookless' => true]);
$check($heavy['rear_bar'] <= TyrePressureCalculator::HOOKLESS_MAX_BAR && $heavy['warnings'] !== [], 'hookless result must be capped at 5 bar with a warning');

// 5. Never absurdly low.
$light = $p(['bike_type' => 'mtb', 'tyre_width_mm' => 66, 'rider_weight_kg' => 45, 'surface' => 'rocky']);
$check($light['front_bar'] >= 1.1, 'never below 1.1 bar');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
printf("Road 28: %.2f/%.2f bar · gravel 40: %.2f/%.2f · MTB 61: %.2f/%.2f\n", $road28['front_bar'], $road28['rear_bar'], $gravel['front_bar'], $gravel['rear_bar'], $mtb['front_bar'], $mtb['rear_bar']);
echo "All tyre pressure checks passed.\n";

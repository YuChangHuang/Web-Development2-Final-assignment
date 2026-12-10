<?php
/** Run from the repo root: php app/tests/MeasurementValidatorTest.php */
require __DIR__ . '/bootstrap.php';

use App\Services\MeasurementValidator as V;

$failures = [];
$expect = static function (array $m, array $errors, array $warnings, string $what) use (&$failures): void {
    $r = V::check($m);
    if (array_keys($r['errors']) !== $errors || array_keys($r['warnings']) !== $warnings) {
        $failures[] = $what . ': got errors [' . implode(',', array_keys($r['errors'])) . '] warnings [' . implode(',', array_keys($r['warnings'])) . ']';
    }
};

$expect(['height_cm' => 180, 'inseam_cm' => 84], [], [], 'normal rider');
$expect(['height_cm' => 180], ['inseam_cm'], [], 'inseam is required');
$expect(['height_cm' => 1.8, 'inseam_cm' => 84], ['height_cm'], [], 'height in metres');
$expect(['height_cm' => 180, 'inseam_cm' => 75], [], ['inseam_cm'], 'short inseam (42%) is a warning');
$expect(['height_cm' => 180, 'inseam_cm' => 65], ['inseam_cm'], [], 'inseam of 36% is an error');
$expect(['height_cm' => 180, 'inseam_cm' => 84, 'arm_span_cm' => 160], [], ['arm_span_cm'], 'odd arm span is a warning');
$expect(['height_cm' => 180, 'inseam_cm' => 84, 'weight_kg' => 500], ['weight_kg'], [], 'weight out of range');
$expect(['height_cm' => 180, 'inseam_cm' => 84, 'sternum_height_cm' => 147, 'arm_length_cm' => 69, 'thigh_length_cm' => 62], [], [], 'average v3 lengths');
$expect(['height_cm' => 180, 'inseam_cm' => 84, 'sternum_height_cm' => 100], ['sternum_height_cm'], ['sternum_height_cm'], 'sternum barely above the inseam');
$expect(['height_cm' => 180, 'inseam_cm' => 84, 'arm_length_cm' => 85], [], ['arm_length_cm'], 'arm span typed as arm length is a warning');
$expect(['height_cm' => 180, 'inseam_cm' => 84, 'thigh_length_cm' => 90], ['thigh_length_cm'], [], 'thigh out of range');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "All measurement checks passed.\n";

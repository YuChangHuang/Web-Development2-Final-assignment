<?php

namespace App\Services;

/**
 * Checks body measurements before they are saved or used.
 *
 * Errors are values that cannot be right (a typo or the wrong unit) and block saving.
 * Warnings are unusual but possible proportions: the rider is asked to measure again, but
 * can keep the value. The same rules run in the browser (frontend/src/utils/measurements.js).
 */
class MeasurementValidator
{
    /** [min, max] accepted values. */
    public const RANGES = [
        'height_cm' => [120, 220],
        'inseam_cm' => [50, 110],
        'arm_span_cm' => [110, 230],
        'shoulder_width_cm' => [25, 60],
        'weight_kg' => [30, 200],
        'sternum_height_cm' => [90, 190],
        'arm_length_cm' => [40, 100],
        'thigh_length_cm' => [35, 80],
    ];

    /**
     * Typical share of height for the optional body lengths, from ANSUR II (2012) means with about
     * three standard deviations either side. Outside it, the rider is asked to measure again.
     */
    private const SHARE_TYPICAL = [
        'sternum_height_cm' => [0.78, 0.85, 'Sternum height is usually 78–85% of your height. Please check you measured to the notch between your collarbones.'],
        'arm_length_cm' => [0.34, 0.43, 'Arm length is usually 34–43% of your height. Please measure from the bony point of the shoulder to the middle of your fist.'],
        'thigh_length_cm' => [0.31, 0.39, 'Thigh length is usually 31–39% of your height. Please measure from the wall behind you to the front of your knee.'],
    ];

    /** Inseam as a share of height: typical range, and the range that is almost certainly a mistake. */
    private const INSEAM_TYPICAL = [0.43, 0.49];
    private const INSEAM_POSSIBLE = [0.38, 0.54];

    /** Arm span as a share of height. */
    private const ARM_TYPICAL = [0.95, 1.07];

    /**
     * @param array<string, mixed> $m height_cm, inseam_cm, arm_span_cm, shoulder_width_cm, weight_kg (any may be missing)
     * @param string[] $required fields that must be present
     * @return array{errors: array<string, string>, warnings: array<string, string>}
     */
    public static function check(array $m, array $required = ['height_cm', 'inseam_cm']): array
    {
        $errors = [];
        $warnings = [];
        $val = static fn (string $k): ?float => isset($m[$k]) && $m[$k] !== '' && is_numeric($m[$k]) ? (float) $m[$k] : null;

        foreach (self::RANGES as $k => [$lo, $hi]) {
            $v = $val($k);
            if ($v === null) {
                if (in_array($k, $required, true)) {
                    $errors[$k] = 'Required.';
                }
                continue;
            }
            if ($v < $lo || $v > $hi) {
                $errors[$k] = sprintf('Must be between %d and %d.', $lo, $hi);
            }
        }

        $h = $val('height_cm');
        $inseam = $val('inseam_cm');
        if ($h !== null && $inseam !== null && !isset($errors['height_cm']) && !isset($errors['inseam_cm'])) {
            $r = $inseam / $h;
            if ($r < self::INSEAM_POSSIBLE[0] || $r > self::INSEAM_POSSIBLE[1]) {
                $errors['inseam_cm'] = sprintf(
                    'An inseam of %d%% of your height is almost certainly a measuring mistake. Most people are between 43%% and 49%%.',
                    round($r * 100)
                );
            } elseif ($r < self::INSEAM_TYPICAL[0] || $r > self::INSEAM_TYPICAL[1]) {
                $warnings['inseam_cm'] = sprintf(
                    'Your inseam is %d%% of your height; most people are between 43%% and 49%%. Please measure again to be sure.',
                    round($r * 100)
                );
            }
        }

        $arm = $val('arm_span_cm');
        if ($h !== null && $arm !== null && !isset($errors['height_cm']) && !isset($errors['arm_span_cm'])) {
            $r = $arm / $h;
            if ($r < self::ARM_TYPICAL[0] || $r > self::ARM_TYPICAL[1]) {
                $warnings['arm_span_cm'] = 'Arm span is usually within a few cm of your height. Please measure again to be sure.';
            }
        }

        if ($h !== null && !isset($errors['height_cm'])) {
            foreach (self::SHARE_TYPICAL as $k => [$lo, $hi, $msg]) {
                $v = $val($k);
                if ($v !== null && !isset($errors[$k]) && ($v / $h < $lo || $v / $h > $hi)) {
                    $warnings[$k] = $msg;
                }
            }
            $sternum = $val('sternum_height_cm');
            if ($sternum !== null && $inseam !== null && !isset($errors['sternum_height_cm']) && $sternum <= $inseam + 20) {
                $errors['sternum_height_cm'] = 'Sternum height must be well above your inseam. Please measure from the floor to the notch between your collarbones.';
            }
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }
}

<?php

namespace App\Services;

/**
 * Turns a video fit check (joint angles and positions measured in the rider's browser, see
 * frontend/src/utils/videoFit/analyse.js) into advice: for each angle, the range we aim for, where
 * the rider is, and what to change, in millimetres where we can work it out.
 *
 * Targets, and where they come from:
 * - Knee flexion at the bottom of the stroke, measured while pedalling: 30–40° (Ferrer-Roca et al.
 *   2012, J Strength Cond Res 26(11):3025-3029). Static measures read about 8° more (Holliday & Swart
 *   2021), so this range is not the static 36° ± 7° the sizing model uses.
 * - Trunk angle above horizontal, by riding style; a 2017 study (J Sports Sci 35(14):1459-1465) tested
 *   35°, 45° and 55°, and recreational riders found the more upright one most comfortable. The ranges
 *   per style are our own rule of thumb around those values.
 * - Elbow, shoulder and closed hip angles: rules of thumb bike fitters use, marked as such.
 * The ankle angle is shown but never used for advice: 2D video measures it poorly
 * (Sport Sciences for Health, 2023).
 */
final class VideoFitAdvice
{
    public const KNEE_BOTTOM = [30.0, 40.0];
    public const TRUNK = ['race' => [32.0, 42.0], 'sport' => [38.0, 50.0], 'comfort' => [48.0, 62.0]];
    public const ELBOW = [12.0, 35.0];
    public const SHOULDER = [75.0, 100.0];
    public const HIP_CLOSED_MIN = 45.0;

    /** Most a saddle should move between two checks (mm); the rider films again after. */
    private const MAX_STEP_MM = 10;

    /**
     * @param array<string, mixed> $result the stored analysis (angles, positions, quality)
     * @param array<string, mixed> $rider  FitAnalysisService::rider()
     * @param float $crankMm crank on the bike
     * @param float $seatAngle effective seat angle of the frame
     * @param bool $full false = free check: the knee verdict only
     * @return array{items: list<array<string, mixed>>, measured: array<string, mixed>, locked: bool, trust: string}
     */
    public static function advise(array $result, array $rider, float $crankMm, float $seatAngle, bool $full): array
    {
        $a = $result['angles'] ?? [];
        $get = static fn (string $joint, string $phase, string $stat = 'median'): ?float =>
            isset($a[$joint][$phase][$stat]) && is_numeric($a[$joint][$phase][$stat]) ? (float) $a[$joint][$phase][$stat] : null;

        $items = [];
        $knee = $get('knee', 'bottom');
        if ($knee !== null) {
            $items[] = self::kneeItem($knee, $rider, $crankMm, $seatAngle);
        }
        if ($full) {
            $trunk = $get('trunk', 'all');
            if ($trunk !== null) {
                $items[] = self::trunkItem($trunk, $rider);
            }
            $hip = $get('hip', 'closed');
            if ($hip !== null) {
                $items[] = $hip < self::HIP_CLOSED_MIN
                    ? self::item('hip', $hip, [self::HIP_CLOSED_MIN, null], 'adjust',
                        'Your hip closes a lot at the top of the stroke. Raise the bar a little or use a shorter stem; a shorter crank also opens the hip.', null, 'rule', 'hip_closed')
                    : self::item('hip', $hip, [self::HIP_CLOSED_MIN, null], 'ok', 'Enough room at the top of the stroke.', null, 'rule');
            }
            $elbow = $get('elbow', 'all');
            if ($elbow !== null) {
                $items[] = self::rangeItem('elbow', $elbow, self::ELBOW,
                    'Arms nearly straight: the bar is a little far, or you lock your elbows. Try a stem 10 mm shorter, and keep the elbows soft.',
                    'Elbows bent a lot: the bar may be close. A stem 10 mm longer gives more room.', 'rule');
            }
            $shoulder = $get('shoulder', 'all');
            if ($shoulder !== null) {
                $items[] = self::rangeItem('shoulder', $shoulder, self::SHOULDER,
                    'Arms reach only a little forward: the bar is close. A longer stem stretches you out.',
                    'Arms reach far forward: the bar is far. A shorter stem or bars with less reach bring it closer.', 'rule');
            }
            $ankle = $get('ankle', 'bottom');
            if ($ankle !== null) {
                $items[] = self::item('ankle', $ankle, [null, null], 'info',
                    'Shown for reference only: a side video cannot measure the ankle reliably, so we do not base advice on it.', null, 'none');
            }
        }

        $p = $result['positions'] ?? null;
        $measured = [];
        if (is_array($p)) {
            foreach (['saddle_height_mm', 'hip_behind_bb_mm', 'hand_reach_mm', 'hand_stack_mm', 'saddle_to_hand_drop_mm', 'seat_angle_deg'] as $k) {
                if (isset($p[$k]) && is_numeric($p[$k])) {
                    $measured[$k] = round((float) $p[$k], $k === 'seat_angle_deg' ? 1 : 0);
                }
            }
            if (isset($measured['hip_behind_bb_mm'])) {
                // Sit-bone point to saddle nose is about 140 mm (as in FitAnalysisService::target()).
                $measured['saddle_setback_mm'] = (int) (round(($measured['hip_behind_bb_mm'] - 140) / 5) * 5);
            }
        }
        $issues = $result['quality']['issues'] ?? [];
        $trust = $issues === [] ? (($result['mode'] ?? '') === 'markers' ? 'high' : 'normal') : 'low';
        return ['items' => $items, 'measured' => $full ? $measured : [], 'locked' => !$full, 'trust' => $trust, 'issues' => $issues];
    }

    /** Knee at the bottom of the stroke → saddle up or down, in mm worked out from the leg model. */
    private static function kneeItem(float $knee, array $rider, float $crank, float $sta): array
    {
        [$lo, $hi] = self::KNEE_BOTTOM;
        if ($knee >= $lo && $knee <= $hi) {
            return self::item('knee', $knee, self::KNEE_BOTTOM, 'ok', 'Saddle height is in the range: keep it.', 0, 'study');
        }
        // Aim 2° inside the nearer edge. The leg model gives how many mm of saddle one degree is worth.
        $aim = $knee > $hi ? $hi - 2 : $lo + 2;
        $mmPerDeg = self::mmPerDegree($rider, $crank, $sta);
        $change = (int) round(($knee - $aim) * $mmPerDeg); // more flexion than wanted → raise
        $step = max(-self::MAX_STEP_MM, min(self::MAX_STEP_MM, $change));
        $text = $change > 0
            ? sprintf('Knee bent too much at the bottom: raise the saddle by %d mm%s.', $step, $change > $step ? ', film again, then raise it more if needed' : '')
            : sprintf('Leg too straight at the bottom: lower the saddle by %d mm%s.', -$step, $change < $step ? ', film again, then lower it more if needed' : '');
        return self::item('knee', $knee, self::KNEE_BOTTOM, 'adjust', $text, $step, 'study',
            $change > 0 ? 'knee_raise' : 'knee_lower', abs($change) > abs($step));
    }

    /** Saddle movement for one degree of knee angle near this rider's saddle height (mm/deg). */
    public static function mmPerDegree(array $rider, float $crank, float $sta): float
    {
        $a = RiderModel::saddleHeight($rider, $crank, $sta, 33.0)['saddle_height_mm'];
        $b = RiderModel::saddleHeight($rider, $crank, $sta, 43.0)['saddle_height_mm'];
        return max(0.8, ($a - $b) / 10.0);
    }

    private static function trunkItem(float $trunk, array $rider): array
    {
        $range = self::TRUNK[$rider['riding_style'] ?? 'sport'] ?? self::TRUNK['sport'];
        [$lo, $hi] = $range;
        if ($trunk >= $lo && $trunk <= $hi) {
            return self::item('trunk', $trunk, $range, 'ok', 'Your back angle suits how you want to ride.', null, 'rule');
        }
        // Raising or lowering the hands moves the shoulders: about trunk length × change in sin(angle).
        $trunkMm = ($rider['height_cm'] ?? 178) * 10 * 0.288;
        $aim = $trunk < $lo ? $lo + 2 : $hi - 2;
        $dy = (int) (round($trunkMm * (sin(deg2rad($aim)) - sin(deg2rad($trunk))) / 5) * 5);
        $text = $dy > 0
            ? sprintf('Lower and longer than your riding style: raise the bar by about %d mm (spacers, a flipped stem or a stem with more rise).', $dy)
            : sprintf('More upright than your riding style: you can lower the bar by about %d mm, a little at a time.', -$dy);
        return self::item('trunk', $trunk, $range, 'adjust', $text, $dy, 'rule', $dy > 0 ? 'trunk_raise' : 'trunk_lower');
    }

    private static function rangeItem(string $key, float $v, array $range, string $low, string $high, string $basis): array
    {
        [$lo, $hi] = $range;
        if ($v < $lo) {
            return self::item($key, $v, $range, 'adjust', $low, null, $basis, $key . '_low');
        }
        if ($v > $hi) {
            return self::item($key, $v, $range, 'adjust', $high, null, $basis, $key . '_high');
        }
        return self::item($key, $v, $range, 'ok', 'In the usual range.', null, $basis);
    }

    /**
     * @param array{0: ?float, 1: ?float} $range
     * @param string $basis study = from a published study, rule = fitters' rule of thumb, none = no advice
     */
    private static function item(string $key, float $value, array $range, string $status, string $text, ?int $changeMm, string $basis, string $code = '', bool $more = false): array
    {
        return [
            'key' => $key,
            // code: which sentence, so the page can show it in the visitor's language; text is the English
            'code' => $code !== '' ? $code : $key . '_' . $status,
            'more' => $more,
            'value' => round($value, 1),
            'range' => $range,
            'status' => $status,
            'text' => $text,
            'change_mm' => $changeMm,
            'basis' => $basis,
        ];
    }
}

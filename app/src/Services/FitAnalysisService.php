<?php

namespace App\Services;

use App\Models\BikeModel;
use App\Models\BodyMeasurementModel;

/**
 * Bike fit by contact points, the way fitters and sizing tools work:
 *
 * 1. From the rider's body, work out where the saddle and the handlebar should be,
 *    relative to the bottom bracket (BB): saddle height from inseam (LeMond: 0.883 x inseam),
 *    then a target saddle-to-bar distance and drop from torso + arm length, riding style
 *    and flexibility.
 * 2. For each frame size, find the stem length and spacer stack that put the bar closest to
 *    that target, within normal ranges. A size that needs a normal stem and spacers fits;
 *    one that needs an extreme stem, or cannot reach the target at all, does not.
 *
 * The same method drives the ranking, compare and bike pages, for every category, so
 * scores can be compared. Constants were tuned so that, for average body proportions, the suggested size matches the
 * brands' own size advice (tests/reference_sizes.php, run by tests/FitAnalysisTest.php).
 * This is an estimate, not a professional bike fit.
 */
class FitAnalysisService
{
    public const STYLES = ['race', 'sport', 'comfort'];
    public const FLEXIBILITY = ['low', 'medium', 'high'];

    public const VERDICT_RECOMMENDED = 'recommended';
    public const VERDICT_ADJUST = 'adjust';
    public const VERDICT_NOT_RECOMMENDED = 'not_recommended';
    public const VERDICT_UNKNOWN = 'unknown';

    /** Road-style bikes share one rider target; mountain bikes use their own. */
    private const DISCIPLINE = [
        'race' => 'road', 'aero' => 'road', 'endurance' => 'road', 'road' => 'road',
        'gravel' => 'gravel', 'mtb' => 'mtb',
    ];

    /**
     * Per discipline:
     * sta        effective seat angle used to place the saddle (deg)
     * hta        head angle when the source does not publish one (deg)
     * reachK     saddle-to-bar horizontal distance as a share of torso + arm length
     * drop       saddle-to-bar drop as a share of saddle height, per riding style
     * stem       [min, max] stem length that counts as normal (mm)
     * stemLimit  [min, max] stem lengths that exist at all (mm)
     * spacers    [min, max] normal spacer stack under the stem (mm)
     * spacerLimit[min, max] possible spacer stack (mm)
     * stemAngle  stem angle relative to the steerer's perpendicular (deg, negative = down)
     * capStack   headset cap + half the stem clamp height (mm)
     * barRise    height of the bar clamp above the grip line (riser bars, mm)
     */
    private const SETUP = [
        'road' => [
            'sta' => 73.5, 'hta' => 72.5, 'reachK' => 0.425,
            'drop' => ['race' => 0.12, 'sport' => 0.095, 'comfort' => 0.065],
            'stem' => [90, 120], 'stemLimit' => [70, 140],
            'spacers' => [5, 35], 'spacerLimit' => [0, 45],
            'stemAngle' => -6.0, 'capStack' => 35, 'barRise' => 0,
        ],
        'gravel' => [
            'sta' => 73.5, 'hta' => 71.0, 'reachK' => 0.413,
            'drop' => ['race' => 0.075, 'sport' => 0.05, 'comfort' => 0.025],
            'stem' => [70, 110], 'stemLimit' => [60, 130],
            'spacers' => [5, 35], 'spacerLimit' => [0, 45],
            'stemAngle' => -6.0, 'capStack' => 35, 'barRise' => 0,
        ],
        'mtb' => [
            'sta' => 76.5, 'hta' => 65.0, 'reachK' => 0.409,
            'drop' => ['race' => 0.03, 'sport' => 0.0, 'comfort' => -0.03],
            'stem' => [35, 60], 'stemLimit' => [30, 80],
            'spacers' => [0, 25], 'spacerLimit' => [0, 35],
            'stemAngle' => 0.0, 'capStack' => 35, 'barRise' => 20,
        ],
    ];

    /** Flexibility shifts the drop (share of saddle height) and the reach. */
    private const FLEX = [
        'low' => ['drop' => -0.03, 'reach' => 0.98],
        'medium' => ['drop' => 0.0, 'reach' => 1.0],
        'high' => ['drop' => 0.02, 'reach' => 1.01],
    ];

    /** Riding style also shortens the reach for a more upright position. */
    private const STYLE_REACH = ['race' => 1.02, 'sport' => 1.0, 'comfort' => 0.96];

    /**
     * Rider data used by the method. Accepts a saved profile or a plain array
     * (for visitors who are not logged in).
     *
     * @param BodyMeasurementModel|array<string, mixed> $m
     * @return array{height_cm: float, inseam_cm: float, arm_span_cm: float, shoulder_width_cm: float, riding_style: string, flexibility: string}
     */
    public static function rider(BodyMeasurementModel|array $m): array
    {
        $get = static fn (string $k) => is_array($m) ? ($m[$k] ?? null) : ($m->$k ?? null);
        $height = (float) $get('height_cm');
        $style = (string) ($get('riding_style') ?? 'sport');
        $flex = (string) ($get('flexibility') ?? 'medium');
        $arm = $get('arm_span_cm');
        $shoulder = $get('shoulder_width_cm');
        return [
            'height_cm' => $height,
            'inseam_cm' => (float) $get('inseam_cm'),
            // Arm span is close to height for most people; use that when it is missing.
            'arm_span_cm' => $arm !== null && (float) $arm > 0 ? (float) $arm : $height,
            'shoulder_width_cm' => $shoulder !== null && (float) $shoulder > 0 ? (float) $shoulder : round($height * 0.23, 1),
            'riding_style' => in_array($style, self::STYLES, true) ? $style : 'sport',
            'flexibility' => in_array($flex, self::FLEXIBILITY, true) ? $flex : 'medium',
        ];
    }

    public static function discipline(?string $category): string
    {
        return self::DISCIPLINE[strtolower((string) $category)] ?? 'road';
    }

    /**
     * Where the saddle and bar should be for this rider on this kind of bike.
     *
     * @param array<string, mixed> $rider from rider()
     * @return array<string, float>
     */
    public function target(array $rider, string $discipline): array
    {
        $s = self::SETUP[$discipline] ?? self::SETUP['road'];
        $flex = self::FLEX[$rider['flexibility']];

        $saddleHeight = 0.883 * $rider['inseam_cm'] * 10; // BB centre to saddle top, mm
        $sta = deg2rad($s['sta']);
        $saddleX = -$saddleHeight * cos($sta);
        $saddleY = $saddleHeight * sin($sta);

        $torso = max(0.0, $rider['height_cm'] - $rider['inseam_cm']);
        $arm = max(0.0, ($rider['arm_span_cm'] - $rider['shoulder_width_cm']) / 2);
        $horizontal = ($torso + $arm) * 10 * $s['reachK'] * self::STYLE_REACH[$rider['riding_style']] * $flex['reach'];
        $drop = $saddleHeight * max(-0.06, $s['drop'][$rider['riding_style']] + $flex['drop']);

        return [
            'saddle_height_mm' => round($saddleHeight),
            'saddle_x_mm' => $saddleX,
            'saddle_y_mm' => $saddleY,
            'bar_x_mm' => $saddleX + $horizontal,
            'bar_y_mm' => $saddleY - $drop,
            'saddle_to_bar_mm' => round($horizontal),
            'drop_mm' => round($drop),
        ];
    }

    /**
     * Fit of one frame size for one rider.
     *
     * @param array<string, mixed> $rider from rider()
     * @return array<string, mixed> score 0-100, verdict, stem/spacers needed, reasons
     */
    public function evaluate(BikeModel $bike, array $rider): array
    {
        $discipline = self::discipline($bike->category ?? 'road');
        $s = self::SETUP[$discipline];

        if (!$bike->stack_mm || !$bike->reach_mm) {
            return [
                'score' => null,
                'verdict' => self::VERDICT_UNKNOWN,
                'discipline' => $discipline,
                'reasons' => ['The brand does not publish stack and reach for this size, so it cannot be scored.'],
            ];
        }

        $t = $this->target($rider, $discipline);
        $hta = deg2rad((float) ($bike->head_tube_angle ?: $s['hta']));
        // Up the steerer: back and up. Stem direction: perpendicular to the steerer plus stem angle.
        $steerX = -cos($hta);
        $steerY = sin($hta);
        $stemDir = (M_PI / 2 - $hta) + deg2rad($s['stemAngle']);
        $stemX = cos($stemDir);
        $stemY = sin($stemDir);

        $best = null;
        for ($stem = $s['stemLimit'][0]; $stem <= $s['stemLimit'][1]; $stem += 10) {
            for ($sp = $s['spacerLimit'][0]; $sp <= $s['spacerLimit'][1]; $sp += 5) {
                $up = $sp + $s['capStack'];
                $x = $bike->reach_mm + $up * $steerX + $stem * $stemX;
                $y = $bike->stack_mm + $up * $steerY + $stem * $stemY + $s['barRise'];
                $dx = $x - $t['bar_x_mm'];
                $dy = $y - $t['bar_y_mm'];
                // Being a little high is easier to live with than being stretched out.
                $miss = sqrt($dx * $dx + ($dy > 0 ? 0.7 * $dy : $dy) ** 2);
                // Prefer the size that needs the most ordinary setup, as brands' size charts do.
                $penalty = self::outside($stem, $s['stem']) * 0.6 + self::outside($sp, $s['spacers']) * 0.5
                    + 0.2 * (abs($stem - array_sum($s['stem']) / 2) + abs($sp - array_sum($s['spacers']) / 2));
                $cost = $miss + $penalty;
                if ($best === null || $cost < $best['cost']) {
                    $best = compact('stem', 'sp', 'miss', 'penalty', 'cost', 'dx', 'dy');
                }
            }
        }

        $score = max(0.0, min(100.0, 100 - $best['cost'] * 1.5));
        $normal = self::outside($best['stem'], $s['stem']) == 0 && self::outside($best['sp'], $s['spacers']) == 0;
        if ($best['miss'] <= 12 && $normal) {
            $verdict = self::VERDICT_RECOMMENDED;
        } elseif ($best['miss'] <= 25) {
            $verdict = self::VERDICT_ADJUST;
        } else {
            $verdict = self::VERDICT_NOT_RECOMMENDED;
        }

        return [
            'score' => round($score, 1),
            'verdict' => $verdict,
            'discipline' => $discipline,
            'stem_mm' => $best['stem'],
            'spacers_mm' => $best['sp'],
            'saddle_height_mm' => $t['saddle_height_mm'],
            'bar_width_mm' => self::barWidth($rider, $discipline),
            'miss_mm' => round($best['miss']),
            'reasons' => $this->reasons($best, $s, $verdict),
        ];
    }

    /**
     * Rank a catalogue: score every size, then keep the best one or two sizes per model.
     *
     * @param BikeModel[] $bikes
     * @param array<string, mixed> $rider
     * @return list<array{bike: BikeModel, fit: array<string, mixed>}> best first
     */
    public function rankModels(array $bikes, array $rider, int $sizesPerModel = 2): array
    {
        $byModel = [];
        foreach ($bikes as $bike) {
            $fit = $this->evaluate($bike, $rider);
            if ($fit['score'] === null) {
                continue;
            }
            $byModel[$bike->brand . '|' . $bike->model][] = ['bike' => $bike, 'fit' => $fit];
        }

        $out = [];
        foreach ($byModel as $rows) {
            usort($rows, static fn ($a, $b) => $b['fit']['score'] <=> $a['fit']['score']);
            $out[] = $rows[0];
            // A second size only when it is a real alternative.
            if ($sizesPerModel > 1 && isset($rows[1]) && $rows[1]['fit']['verdict'] !== self::VERDICT_NOT_RECOMMENDED
                && $rows[0]['fit']['score'] - $rows[1]['fit']['score'] <= 8) {
                $out[] = $rows[1];
            }
        }
        usort($out, static fn ($a, $b) => self::compareFits($a['fit'], $b['fit']));
        return $out;
    }

    /**
     * Sort order for fit results: verdict first (a good fit always lists above one that needs changes), then score.
     */
    public static function compareFits(array $a, array $b): int
    {
        $tier = [self::VERDICT_RECOMMENDED => 0, self::VERDICT_ADJUST => 1, self::VERDICT_NOT_RECOMMENDED => 2, self::VERDICT_UNKNOWN => 3];
        return [$tier[$a['verdict']] ?? 3, -($a['score'] ?? -1)] <=> [$tier[$b['verdict']] ?? 3, -($b['score'] ?? -1)];
    }

    /** Best size of one model for this rider, or null when no size can be scored. */
    public function bestSize(array $sizes, array $rider): ?array
    {
        $ranked = $this->rankModels($sizes, $rider, 1);
        return $ranked[0] ?? null;
    }

    private static function outside(float $v, array $range): float
    {
        if ($v < $range[0]) {
            return $range[0] - $v;
        }
        if ($v > $range[1]) {
            return $v - $range[1];
        }
        return 0.0;
    }

    private static function barWidth(array $rider, string $discipline): int
    {
        if ($discipline === 'mtb') {
            return $rider['height_cm'] < 170 ? 760 : 780;
        }
        // Road and gravel: bar width close to shoulder width, in the 2 cm steps bars come in.
        $w = (int) (round($rider['shoulder_width_cm'] / 2) * 20);
        return max(360, min(460, $discipline === 'gravel' ? $w + 20 : $w));
    }

    /** @return list<string> */
    private function reasons(array $best, array $s, string $verdict): array
    {
        $r = [];
        if ($verdict === self::VERDICT_RECOMMENDED) {
            $r[] = sprintf('Fits with a normal %d mm stem and %d mm of spacers.', $best['stem'], $best['sp']);
        } else {
            $r[] = sprintf('Closest setup: %d mm stem and %d mm of spacers.', $best['stem'], $best['sp']);
        }
        if ($best['dx'] < -12) {
            $r[] = 'Frame is short for you: even a long stem leaves the bars too close.';
        } elseif ($best['dx'] > 12) {
            $r[] = 'Frame is long for you: even a short stem leaves you stretched out.';
        }
        if ($best['dy'] < -12) {
            $r[] = 'Front end is low for you: the bars end up lower than your target.';
        } elseif ($best['dy'] > 12) {
            $r[] = 'Front end is tall for you: the bars end up higher than your target.';
        }
        if ($verdict !== self::VERDICT_RECOMMENDED && count($r) === 1 && $best['miss'] > 12) {
            $r[] = sprintf('Even then the bars end up about %d mm from your target position.', round($best['miss']));
        }
        if ($best['stem'] > $s['stem'][1]) {
            $r[] = 'Needs a longer stem than usual, which makes steering slower.';
        } elseif ($best['stem'] < $s['stem'][0]) {
            $r[] = 'Needs a shorter stem than usual, which makes steering twitchy.';
        }
        if ($best['sp'] > $s['spacers'][1]) {
            $r[] = 'Needs a tall stack of spacers under the stem.';
        } elseif ($best['sp'] < $s['spacers'][0]) {
            $r[] = 'Needs the stem slammed all the way down, with no room to go lower.';
        }
        return $r;
    }
}

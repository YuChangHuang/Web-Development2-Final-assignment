<?php

namespace App\Services;

use App\Models\BikeModel;
use App\Models\BodyMeasurementModel;

/**
 * Bike fit by contact points, the way fitters and sizing tools work:
 *
 * 1. From the rider's body, work out where the saddle and the handlebar should be,
 *    relative to the bottom bracket (BB). Saddle height comes from a two-dimensional leg model
 *    (RiderModel): the height at which the knee is bent 36° at the bottom of the stroke, the mean
 *    of 50 trained cyclists in Holliday & Swart (2021), so crank length, seat angle and foot length
 *    count. The bar clamp follows the same study's measures: reach as a share of stature from a 74°
 *    line through the BB, and drop as a share of saddle height. Riding style, flexibility, riding
 *    experience and pain move that target (newer riders and riders with back, neck or hand pain sit
 *    more upright; less flexible riders also get a lower saddle).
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
    public const EXPERIENCE = ['new', 'some', 'experienced'];
    /** Pain or old injuries the rider can tell us about. */
    public const PAIN = ['back', 'neck', 'hands', 'knees', 'saddle'];

    /**
     * Standing toe touch (legs straight): how far the fingertips stay above the floor, and the
     * flexibility it stands for. Hamstring and lower-back flexibility set how low a rider can go
     * (Holliday & Swart 2021 used the sit-and-reach test; a toe touch is the version people can do at home).
     */
    public const TOE_TOUCH = ['gt20' => 'low', '10_20' => 'low', 'lt10' => 'medium', 'floor' => 'high'];

    /** Forearm plank held steadily: a simple home check of trunk strength. */
    public const PLANK = ['lt30' => 'weak', '30_60' => 'fair', '60_90' => 'good', 'gt90' => 'strong'];

    /**
     * A weak trunk tires holding a long, low position: we ease the drop (share of saddle height).
     * A rule of thumb fitters use, not a measured value.
     */
    private const CORE_DROP = ['weak' => -0.02, 'fair' => -0.01, 'good' => 0.0, 'strong' => 0.0];

    /**
     * Average proportions (share of stature, ANSUR II 2012 means) used to compare a rider's own
     * torso and arms with a typical body of the same height.
     */
    private const AVG_SHARE = ['sternum' => 0.815, 'inseam' => 0.47, 'arm' => 0.385];

    /** How far measured torso and arm length may move the reach target, either way. */
    private const PROPORTION_LIMIT = 0.06;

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
     * sta        effective seat angle used to place the saddle when the bike's is not published
     *            or not plausible (deg); mountain bikes always use this one, because their
     *            published angles are measured at very different saddle heights
     * hta        head angle when the source does not publish one (deg)
     * reachK     bar clamp ahead of a 74° line through the BB, as a share of stature. Holliday & Swart
     *            (2021) measured 35.9 ± 1.2% on trained road riders; the road value is set to match the
     *            brands' size charts, which ask for a slightly longer reach. Gravel and mountain values
     *            are scaled from it, because no comparable study exists for them.
     * drop       saddle-to-bar drop as a share of saddle height, per riding style. Road 'sport' is the
     *            study's mean of 13.0% (± 3.6%).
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
            'sta' => 73.5, 'hta' => 72.5, 'reachK' => 0.381,
            'drop' => ['race' => 0.155, 'sport' => 0.13, 'comfort' => 0.10],
            'stem' => [90, 120], 'stemLimit' => [70, 140],
            'spacers' => [5, 35], 'spacerLimit' => [0, 45],
            'stemAngle' => -6.0, 'capStack' => 35, 'barRise' => 0,
        ],
        'gravel' => [
            'sta' => 73.5, 'hta' => 71.0, 'reachK' => 0.366,
            'drop' => ['race' => 0.095, 'sport' => 0.07, 'comfort' => 0.045],
            'stem' => [70, 110], 'stemLimit' => [60, 130],
            'spacers' => [5, 35], 'spacerLimit' => [0, 45],
            'stemAngle' => -6.0, 'capStack' => 35, 'barRise' => 0,
        ],
        'mtb' => [
            'sta' => 76.5, 'hta' => 65.0, 'reachK' => 0.391,
            'drop' => ['race' => 0.048, 'sport' => 0.018, 'comfort' => -0.012],
            'stem' => [35, 60], 'stemLimit' => [30, 80],
            'spacers' => [0, 25], 'spacerLimit' => [0, 35],
            'stemAngle' => 0.0, 'capStack' => 35, 'barRise' => 20,
        ],
    ];

    /** Reach is measured from a line through the BB at this angle (Holliday & Swart 2021). */
    private const REACH_LINE_DEG = 74.0;

    /** Flexibility shifts the drop (share of saddle height) and the reach. */
    private const FLEX = [
        'low' => ['drop' => -0.03, 'reach' => 0.98],
        'medium' => ['drop' => 0.0, 'reach' => 1.0],
        'high' => ['drop' => 0.02, 'reach' => 1.01],
    ];

    /** Riding style also shortens the reach for a more upright position. */
    private const STYLE_REACH = ['race' => 1.02, 'sport' => 1.0, 'comfort' => 0.96];

    /** Newer riders are not used to a long, low position yet. */
    private const EXPERIENCE_SHIFT = [
        'new' => ['drop' => -0.02, 'reach' => 0.98],
        'some' => ['drop' => 0.0, 'reach' => 1.0],
        'experienced' => ['drop' => 0.0, 'reach' => 1.0],
    ];

    /** Pain that a higher, shorter front end relieves (share of saddle height, reach factor). */
    private const PAIN_SHIFT = [
        'back' => ['drop' => -0.02, 'reach' => 0.98],
        'neck' => ['drop' => -0.02, 'reach' => 0.98],
        'hands' => ['drop' => -0.01, 'reach' => 0.99],
    ];

    /** Plain advice for each kind of pain, shown with the result. */
    private const PAIN_TIPS = [
        'back' => 'Lower back pain: we raised and shortened your target position. Strengthening your core helps more than any bike part.',
        'neck' => 'Neck or shoulder pain: we raised and shortened your target position so you do not have to look up as much. Keep your elbows soft.',
        'hands' => 'Numb hands or sore wrists: we moved a little weight off your hands. Wider, padded bar tape or ergonomic grips and gloves help too.',
        'knees' => 'Knee pain: check your saddle height first (pain at the front of the knee often means too low, at the back too high) and have your cleats set so your knees track straight.',
        'saddle' => 'Saddle pain or numbness: saddle width should match your sit bones, which most bike shops can measure. Keep the saddle level or tilted down by one or two degrees.',
    ];

    /**
     * Rider data used by the method. Accepts a saved profile or a plain array
     * (for visitors who are not logged in).
     *
     * @param BodyMeasurementModel|array<string, mixed> $m
     * @return array{height_cm: float, inseam_cm: float, arm_span_cm: float, shoulder_width_cm: float, riding_style: string, flexibility: string, experience: string, pain: list<string>}
     */
    public static function rider(BodyMeasurementModel|array $m): array
    {
        $get = static fn (string $k) => is_array($m) ? ($m[$k] ?? null) : ($m->$k ?? null);
        $height = (float) $get('height_cm');
        $style = (string) ($get('riding_style') ?? 'sport');
        $flex = (string) ($get('flexibility') ?? 'medium');
        $exp = (string) ($get('experience') ?? 'some');
        $arm = $get('arm_span_cm');
        $shoulder = $get('shoulder_width_cm');
        $len = static function ($v): ?float {
            return $v !== null && $v !== '' && is_numeric($v) && (float) $v > 0 ? (float) $v : null;
        };
        $toe = (string) ($get('toe_touch') ?? '');
        $toe = isset(self::TOE_TOUCH[$toe]) ? $toe : null;
        $plank = (string) ($get('plank') ?? '');
        $plank = isset(self::PLANK[$plank]) ? $plank : null;
        // The toe-touch test, when done, replaces the self-rated flexibility.
        if ($toe !== null) {
            $flex = self::TOE_TOUCH[$toe];
        }
        return [
            'height_cm' => $height,
            'inseam_cm' => (float) $get('inseam_cm'),
            // Arm span is close to height for most people; use that when it is missing.
            'arm_span_cm' => $arm !== null && (float) $arm > 0 ? (float) $arm : $height,
            'shoulder_width_cm' => $shoulder !== null && (float) $shoulder > 0 ? (float) $shoulder : round($height * 0.23, 1),
            // False when shoulder width was estimated from height; the bar-width advice then says so.
            'shoulder_measured' => $shoulder !== null && (float) $shoulder > 0,
            'riding_style' => in_array($style, self::STYLES, true) ? $style : 'sport',
            'flexibility' => in_array($flex, self::FLEXIBILITY, true) ? $flex : 'medium',
            'experience' => in_array($exp, self::EXPERIENCE, true) ? $exp : 'some',
            'pain' => self::painList($get('pain')),
            'sternum_height_cm' => $len($get('sternum_height_cm')),
            'arm_length_cm' => $len($get('arm_length_cm')),
            'thigh_length_cm' => $len($get('thigh_length_cm')),
            'toe_touch' => $toe,
            'plank' => $plank,
            'core' => $plank !== null ? self::PLANK[$plank] : null,
        ];
    }

    /**
     * Pain as a clean list in a fixed order. Accepts a list or a comma-separated string.
     *
     * @return list<string>
     */
    public static function painList(mixed $v): array
    {
        $items = is_array($v) ? $v : explode(',', (string) $v);
        $items = array_map(static fn ($x) => trim((string) $x), $items);
        return array_values(array_intersect(self::PAIN, $items));
    }

    /**
     * Advice that follows from the rider's answers rather than from one bike.
     *
     * @param array<string, mixed> $rider from rider()
     * @return list<string>
     */
    public static function riderTips(array $rider): array
    {
        $tips = [];
        if ($rider['experience'] === 'new') {
            $tips[] = 'New to road or mountain bikes: we set your target a little higher and closer. After a season, you may like a longer, lower position.';
        }
        foreach ($rider['pain'] as $p) {
            $tips[] = self::PAIN_TIPS[$p];
        }
        if ($rider['pain'] !== []) {
            $tips[] = 'Pain that does not go away after these changes is a reason to see a doctor or physiotherapist, and a professional bike fitter.';
        }
        return $tips;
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
    public function target(array $rider, string $discipline, ?float $seatAngle = null, ?float $crankMm = null): array
    {
        $s = self::SETUP[$discipline] ?? self::SETUP['road'];
        $flex = self::FLEX[$rider['flexibility']];
        $exp = self::EXPERIENCE_SHIFT[$rider['experience'] ?? 'some'] ?? self::EXPERIENCE_SHIFT['some'];
        $dropShift = $flex['drop'] + $exp['drop'];
        $reachFactor = $flex['reach'] * $exp['reach'];
        $painDrop = 0.0;
        $painReach = 1.0;
        foreach ($rider['pain'] ?? [] as $p) {
            if (isset(self::PAIN_SHIFT[$p])) {
                // Several kinds of pain do not add up without limit: the strongest one counts.
                $painDrop = min($painDrop, self::PAIN_SHIFT[$p]['drop']);
                $painReach = min($painReach, self::PAIN_SHIFT[$p]['reach']);
            }
        }
        $dropShift += $painDrop;
        $reachFactor *= $painReach;
        $dropShift += self::CORE_DROP[$rider['core'] ?? 'good'] ?? 0.0;
        $reachFactor *= self::proportionFactor($rider);

        // The frame's own seat angle puts the saddle further forward or back; use it when it is plausible.
        $staDeg = $discipline !== 'mtb' && $seatAngle !== null && $seatAngle >= 70 && $seatAngle <= 77 ? $seatAngle : $s['sta'];
        $sta = deg2rad($staDeg);
        // Saddle height from the knee angle at the bottom of the stroke (see RiderModel), so crank length,
        // seat angle and foot length count. BB centre to saddle top, mm.
        // The crank fitted to the bike when one is known (current-bike report), else the length we advise.
        $crank = $crankMm ?? self::crankLength($rider, $discipline);
        $leg = self::legModel($rider, $crank, $staDeg);
        $saddleHeight = $leg['saddle_height_mm'];
        $saddleX = -$saddleHeight * cos($sta);
        $saddleY = $saddleHeight * sin($sta);

        // Bar clamp: drop as a share of saddle height, and reach as a share of stature, measured
        // horizontally from a 74° line through the BB, as in Holliday & Swart (2021): trained road riders
        // averaged 35.9 ± 1.2% of stature and a drop of 13.0 ± 3.6% of saddle height.
        $drop = $saddleHeight * max(-0.06, $s['drop'][$rider['riding_style']] + $dropShift + self::smallRiderDrop($rider['height_cm']));
        $barY = $saddleY - $drop;
        $reach = $rider['height_cm'] * 10 * $s['reachK'] * self::STYLE_REACH[$rider['riding_style']] * $reachFactor;
        // Saddle-to-bar distance is the rider's own; worked out on the discipline's usual seat angle and then
        // carried to where this frame puts the saddle, so a steeper frame also moves the bar target forward.
        $horizontal = -$barY / tan(deg2rad(self::REACH_LINE_DEG)) + $reach + $saddleHeight * cos(deg2rad($s['sta']));
        $barX = $saddleX + $horizontal;

        // Setback: how far the saddle nose sits behind the BB, horizontally. Saddle height is measured to
        // where the sit bones rest, about 140 mm behind the nose. Uses the discipline's usual seat angle,
        // because the right setback belongs to the rider, not to the frame.
        $setback = $saddleHeight * cos(deg2rad($s['sta'])) - 140;

        return [
            'saddle_height_mm' => round($saddleHeight),
            'saddle_setback_mm' => $discipline === 'mtb' ? null : (int) (round($setback / 5) * 5),
            'saddle_x_mm' => $saddleX,
            'saddle_y_mm' => $saddleY,
            'bar_x_mm' => $barX,
            'bar_y_mm' => $barY,
            'knee_flexion_deg' => round($leg['knee_flexion_deg'], 1),
            'crank_mm' => $crank,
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

        $s = self::scaledStems($s, $discipline, $rider['height_cm']);
        $t = $this->target($rider, $discipline, $bike->seat_tube_angle !== null ? (float) $bike->seat_tube_angle : null);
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
                    + 0.3 * (abs($stem - array_sum($s['stem']) / 2) + abs($sp - array_sum($s['spacers']) / 2));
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
            'saddle_setback_mm' => $t['saddle_setback_mm'],
            'crank_length_mm' => self::crankLength($rider, $discipline),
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
            usort($rows, static fn ($a, $b) => [$b['fit']['score'], $a['fit']['miss_mm']] <=> [$a['fit']['score'], $b['fit']['miss_mm']]);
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
     * Sort order for fit results: verdict first (a good fit always lists above one that needs changes), then score,
     * then the smaller miss (two sizes that are both far off still differ in how far).
     */
    public static function compareFits(array $a, array $b): int
    {
        $tier = [self::VERDICT_RECOMMENDED => 0, self::VERDICT_ADJUST => 1, self::VERDICT_NOT_RECOMMENDED => 2, self::VERDICT_UNKNOWN => 3];
        return [$tier[$a['verdict']] ?? 3, -($a['score'] ?? -1), $a['miss_mm'] ?? 0] <=> [$tier[$b['verdict']] ?? 3, -($b['score'] ?? -1), $b['miss_mm'] ?? 0];
    }

    /** Best size of one model for this rider, or null when no size can be scored. */
    public function bestSize(array $sizes, array $rider): ?array
    {
        $ranked = $this->rankModels($sizes, $rider, 1);
        return $ranked[0] ?? null;
    }

    /**
     * "Normal" stem lengths depend on the rider: small riders on small frames use shorter stems,
     * tall riders longer ones (about 8 mm per 10 cm of height on road bikes, around a 175 cm rider).
     */
    private static function scaledStems(array $s, string $discipline, float $heightCm): array
    {
        $perCm = $discipline === 'mtb' ? 0.4 : 0.8;
        $shift = (int) (round(($heightCm - 175) * $perCm / 10) * 10);
        foreach (['stem', 'stemLimit'] as $k) {
            $s[$k] = [max(30, $s[$k][0] + $shift), $s[$k][1] + $shift];
        }
        return $s;
    }

    /** Normal and possible stem and spacer ranges, stem angle and cap stack for this rider and discipline. */
    public static function setupFor(string $discipline, float $heightCm): array
    {
        return self::scaledStems(self::SETUP[$discipline] ?? self::SETUP['road'], $discipline, $heightCm);
    }

    /** Saddle height (BB centre to saddle top, mm) for this rider with a given crank and seat angle. */
    public static function saddleHeightFor(array $rider, float $crankMm, float $seatAngleDeg): float
    {
        return self::legModel($rider, $crankMm, $seatAngleDeg)['saddle_height_mm'];
    }

    /** Seat angle the method uses for this frame: its own when plausible, else the discipline's usual one. */
    public static function seatAngleFor(BikeModel $bike): float
    {
        $discipline = self::discipline($bike->category ?? 'road');
        $sta = $bike->seat_tube_angle !== null ? (float) $bike->seat_tube_angle : null;
        return $discipline !== 'mtb' && $sta !== null && $sta >= 70 && $sta <= 77 ? $sta : self::SETUP[$discipline]['sta'];
    }

    public static function normalStems(string $discipline, float $heightCm): array
    {
        return self::scaledStems(self::SETUP[$discipline] ?? self::SETUP['road'], $discipline, $heightCm)['stem'];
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

    /**
     * Torso and arms longer or shorter than average for the rider's height move the reach target in
     * proportion: torso = sternal notch height minus inseam, arm = shoulder to the centre of the fist.
     * Without both measurements the average body is assumed (factor 1). Limited to ±6%.
     *
     * @param array<string, mixed> $rider from rider()
     */
    public static function proportionFactor(array $rider): float
    {
        $sternum = $rider['sternum_height_cm'] ?? null;
        $arm = $rider['arm_length_cm'] ?? null;
        $h = (float) ($rider['height_cm'] ?? 0);
        if ($sternum === null || $arm === null || $h <= 0) {
            return 1.0;
        }
        $own = ($sternum - $rider['inseam_cm']) + $arm;
        $avg = $h * (self::AVG_SHARE['sternum'] - self::AVG_SHARE['inseam'] + self::AVG_SHARE['arm']);
        return max(1 - self::PROPORTION_LIMIT, min(1 + self::PROPORTION_LIMIT, $own / $avg));
    }

    /**
     * Small frames cannot go as low relative to their rider: wheel size and the shortest head tube set a
     * minimum stack. Below 175 cm the drop target eases by 0.06% of saddle height per cm.
     */
    private static function smallRiderDrop(float $heightCm): float
    {
        return min(0.0, ($heightCm - 175) * 0.0006);
    }

    /** @var array<string, array<string, float>> saddle-height solutions, keyed by rider and frame */
    private static array $legCache = [];

    /** RiderModel::saddleHeight with a cache: a ranking asks the same question for many sizes. */
    private static function legModel(array $rider, float $crank, float $staDeg): array
    {
        $knee = RiderModel::kneeTarget($rider);
        $key = implode('|', [$rider['height_cm'], $rider['inseam_cm'], $rider['thigh_length_cm'] ?? '', $crank, round($staDeg, 2), $knee]);
        return self::$legCache[$key] ??= RiderModel::saddleHeight($rider, $crank, $staDeg, $knee);
    }

    /**
     * Crank length from inseam, in the sizes cranks are sold in. Shorter cranks are easier on hips
     * and knees and leave more room at the front of the pedal stroke; mountain bikes stay at
     * 170 mm or less for ground clearance.
     */
    public static function crankLength(array $rider, string $discipline): float
    {
        $inseam = $rider['inseam_cm'];
        $mm = match (true) {
            $inseam < 74 => 160.0,
            $inseam < 79 => 165.0,
            $inseam < 85 => 170.0,
            $inseam < 90 => 172.5,
            default => 175.0,
        };
        if ($rider['pain'] !== [] && in_array('knees', $rider['pain'], true)) {
            $mm -= 5.0;
        }
        if ($discipline === 'mtb') {
            $mm = min($mm, 170.0);
        }
        return max(155.0, $mm);
    }

    public static function barWidth(array $rider, string $discipline): int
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

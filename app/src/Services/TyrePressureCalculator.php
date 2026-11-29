<?php

namespace App\Services;

/**
 * Starting tyre pressures, front and rear.
 *
 * Pressure goes up with the total weight on the bike (rider + bike + luggage) and down with the
 * tyre's real width on the rim, then a rougher surface and wet weather lower it further. The rear
 * carries more of the weight than the front, so it gets more pressure.
 *
 * Calibrated so a 75 kg rider on a 10 kg road bike with 28 mm tubeless tyres on smooth asphalt gets
 * about 4.4 / 4.6 bar, close to the published guides from tyre and wheel makers. The result is a
 * starting point to fine-tune from, not a safe maximum: the limits printed on the tyre and the rim
 * always win.
 */
class TyrePressureCalculator
{
    public const BIKE_TYPES = ['road', 'gravel', 'mtb'];
    public const SURFACES = ['smooth', 'rough', 'mixed', 'gravel', 'trail', 'rocky'];

    /** Hookless rims: ETRTO / ISO limit for any tyre. */
    public const HOOKLESS_MAX_BAR = 5.0;

    private const PSI_PER_BAR = 14.5038;

    /** Rear pressure for the reference setup: 85 kg in total on 28 mm tubeless, smooth asphalt. */
    private const REFERENCE_BAR = 4.6;
    private const REFERENCE_WEIGHT_KG = 85.0;
    private const REFERENCE_WIDTH_MM = 28.0;

    /** How much lower the surface lets you go. */
    private const SURFACE_FACTOR = [
        'smooth' => 1.0,   // good asphalt
        'rough' => 0.93,   // worn asphalt, chip seal
        'mixed' => 0.84,   // part asphalt, part smooth gravel
        'gravel' => 0.74,  // loose or coarse gravel
        'trail' => 0.74,   // dirt singletrack
        'rocky' => 0.68,   // rocks and roots
    ];

    /**
     * Per bike type:
     * share      share of the total weight on the rear wheel
     * front      front pressure as a share of rear (the front carries less and needs grip)
     * bike       typical bike weight when none is given (kg)
     * width      tyre width range that makes sense for this type (mm)
     * surface    default surface
     */
    private const BIKE = [
        'road' => ['share' => 0.55, 'front' => 0.95, 'bike' => 9.0, 'width' => [23, 35], 'surface' => 'smooth'],
        'gravel' => ['share' => 0.56, 'front' => 0.94, 'bike' => 10.0, 'width' => [32, 57], 'surface' => 'gravel'],
        'mtb' => ['share' => 0.60, 'front' => 0.90, 'bike' => 14.0, 'width' => [50, 76], 'surface' => 'trail'],
    ];

    /** Tyres with inner tubes need a little more to avoid pinch flats. */
    private const TUBE_FACTOR = 1.07;

    /** Wet: a bit lower for grip. */
    private const WET_FACTOR = 0.95;

    /** Lowest pressure we ever suggest (bar). Below this the tyre can roll off or the rim gets hit. */
    private const MIN_BAR = 1.1;

    /**
     * @param array{
     *   rider_weight_kg: float, bike_weight_kg?: ?float, luggage_kg?: ?float,
     *   bike_type?: string, tyre_width_mm: float, rim_internal_mm?: ?float,
     *   tubeless?: bool, hookless?: bool, surface?: string, wet?: bool
     * } $in
     * @return array<string, mixed>
     */
    public function calculate(array $in): array
    {
        $type = in_array($in['bike_type'] ?? null, self::BIKE_TYPES, true) ? $in['bike_type'] : 'road';
        $b = self::BIKE[$type];
        $surface = in_array($in['surface'] ?? null, self::SURFACES, true) ? $in['surface'] : $b['surface'];
        $tubeless = (bool) ($in['tubeless'] ?? true);
        $hookless = (bool) ($in['hookless'] ?? false);
        $wet = (bool) ($in['wet'] ?? false);

        $rider = (float) $in['rider_weight_kg'];
        $bike = isset($in['bike_weight_kg']) && $in['bike_weight_kg'] > 0 ? (float) $in['bike_weight_kg'] : $b['bike'];
        $luggage = isset($in['luggage_kg']) && $in['luggage_kg'] > 0 ? (float) $in['luggage_kg'] : 0.0;
        $total = $rider + $bike + $luggage;

        $width = (float) $in['tyre_width_mm'];
        $rim = isset($in['rim_internal_mm']) && $in['rim_internal_mm'] > 0 ? (float) $in['rim_internal_mm'] : null;
        $effectiveWidth = self::effectiveWidth($width, $rim);

        $rear = self::REFERENCE_BAR
            * ($total / self::REFERENCE_WEIGHT_KG) ** 0.8
            * (self::REFERENCE_WIDTH_MM / $effectiveWidth)
            * self::SURFACE_FACTOR[$surface]
            * ($tubeless ? 1.0 : self::TUBE_FACTOR)
            * ($wet ? self::WET_FACTOR : 1.0);
        $front = $rear * $b['front'];

        $warnings = [];
        $max = $hookless ? self::HOOKLESS_MAX_BAR : null;
        if ($max !== null && $rear > $max) {
            $warnings[] = sprintf(
                'Hookless rims are limited to %.1f bar (%.1f psi), so the result is capped. A wider tyre lets you run less pressure.',
                $max,
                $max * self::PSI_PER_BAR
            );
            $rear = min($rear, $max);
            $front = min($front, $max);
        }
        if ($hookless && !$tubeless) {
            $warnings[] = 'Most hookless rims are made for tubeless tyres only. Check that your tyre and rim allow inner tubes.';
        }
        if ($front < self::MIN_BAR || $rear < self::MIN_BAR) {
            $warnings[] = 'This is very low. Below about 1.1 bar the tyre can fold in corners or the rim can hit rocks; consider tyre inserts or a wider tyre.';
            $front = max($front, self::MIN_BAR);
            $rear = max($rear, self::MIN_BAR);
        }
        if ($width < $b['width'][0] || $width > $b['width'][1]) {
            $warnings[] = sprintf(
                '%d mm is unusual for a %s bike (most use %d–%d mm). Check the bike type.',
                round($width),
                $type === 'mtb' ? 'mountain' : $type,
                $b['width'][0],
                $b['width'][1]
            );
        }
        if ($rim !== null && ($width < $rim * 1.2 || $width > $rim * 2.8)) {
            $warnings[] = 'This tyre and rim width are a poor match. Check the tyre maker\'s compatibility chart.';
        }

        return [
            'bike_type' => $type,
            'surface' => $surface,
            'tubeless' => $tubeless,
            'hookless' => $hookless,
            'wet' => $wet,
            'rider_weight_kg' => round($rider, 1),
            'bike_weight_kg' => round($bike, 1),
            'bike_weight_assumed' => !(isset($in['bike_weight_kg']) && $in['bike_weight_kg'] > 0),
            'luggage_kg' => round($luggage, 1),
            'total_weight_kg' => round($total, 1),
            'rear_load_share' => $b['share'],
            'tyre_width_mm' => round($width, 1),
            'rim_internal_mm' => $rim,
            'effective_width_mm' => round($effectiveWidth, 1),
            'front_bar' => self::roundBar($front),
            'rear_bar' => self::roundBar($rear),
            'front_psi' => (int) round($front * self::PSI_PER_BAR),
            'rear_psi' => (int) round($rear * self::PSI_PER_BAR),
            'max_bar' => $max,
            'warnings' => $warnings,
            'tips' => self::tips($type, $surface, $tubeless),
        ];
    }

    /**
     * A tyre's real width depends on the rim: about 0.4 mm wider per mm of extra rim width
     * compared with the rim it was measured on.
     */
    public static function effectiveWidth(float $tyreWidth, ?float $rimInternal): float
    {
        if ($rimInternal === null) {
            return $tyreWidth;
        }
        $referenceRim = 13 + 0.3 * $tyreWidth;
        return max($tyreWidth * 0.85, $tyreWidth + 0.4 * ($rimInternal - $referenceRim));
    }

    private static function roundBar(float $bar): float
    {
        return round($bar * 20) / 20; // nearest 0.05 bar, about what a pump gauge shows
    }

    /** @return string[] */
    private static function tips(string $type, string $surface, bool $tubeless): array
    {
        $tips = [
            'Set pressure with cold tyres before the ride, with a gauge you trust; pump gauges often read 0.2–0.3 bar off.',
            'Start here, then go up or down 0.1–0.2 bar at a time. If the bike feels slow and bouncy on rough roads, go lower; if it feels vague in corners or you hit the rim, go higher.',
        ];
        if (!$tubeless) {
            $tips[] = 'With inner tubes, pinch flats are the main risk of going too low.';
        }
        if ($type !== 'road' || $surface !== 'smooth') {
            $tips[] = 'On long mixed rides, set pressure for the roughest part you care about most.';
        }
        return $tips;
    }
}

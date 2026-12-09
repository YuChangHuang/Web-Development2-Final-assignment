<?php

namespace App\Services;

/**
 * A two-dimensional "virtual rider" used to find saddle height from joint angles instead of a
 * single inseam multiplier.
 *
 * The leg is a chain hip → knee → ankle → ball of the foot, sitting on the saddle and with the
 * pedal at the bottom of the stroke (6 o'clock). Saddle height is the height at which this chain
 * has the target knee angle while the ankle holds its natural angle. Because the whole chain is
 * modelled, crank length, the frame's seat angle and foot length all change the answer, which an
 * inseam multiplier such as LeMond's 0.883 cannot do.
 *
 * Sources:
 * - Target angles at 6 o'clock (knee flexion 36° ± 7°, ankle 116° ± 7°), measured statically on
 *   50 trained road cyclists: Holliday & Swart (2021), Sports Medicine and Health Science 3(2):93-100.
 * - Same knee range recommended in reviews: Swart & Holliday (2019), Current Sports Medicine Reports
 *   18(12):490-496; Bini, Hume & Croft (2011), Sports Medicine 41(6):463-476.
 * - Segment proportions (thigh, shank, ankle height, foot length as shares of body height):
 *   Winter, D. A. (2009), Biomechanics and Motor Control of Human Movement, 4th ed., Wiley.
 * - Riders with less hamstring and lower-back flexibility ride a lower saddle: Holliday & Swart (2021).
 *
 * Calibration (one number, HIP_ABOVE_SADDLE_MM): chosen so the average rider of Holliday & Swart
 * (stature 180.7 cm, saddle height + crank 942.8 mm, seat line 74°) gets their mean knee angle of 36°,
 * assuming an inseam of 47% of stature and 172.5 mm cranks, because the study reports neither.
 * Pedal and shoe stack is an assumption too. This is a model, not a measurement of the rider.
 */
final class RiderModel
{
    /** Knee flexion at 6 o'clock, static, natural ankle (Holliday & Swart 2021: 36 ± 7°). */
    public const KNEE_FLEXION_DEG = 36.0;

    /** Ankle angle between shank and foot at 6 o'clock (Holliday & Swart 2021: 116 ± 7°). */
    public const ANKLE_DEG = 116.0;

    /** Trochanteric leg length over inseam: 0.54 of stature (Holliday & Swart's riders) over 0.47. */
    private const LEG_OVER_INSEAM = 0.5396 / 0.47;

    /** Winter (2009) heights as shares of stature: greater trochanter, knee, ankle; foot length. */
    private const W_HIP = 0.530;
    private const W_KNEE = 0.285;
    private const W_ANKLE = 0.039;
    private const W_FOOT = 0.152;

    /** Ball of the foot (cleat) ahead of the ankle, as a share of foot length. */
    private const BALL_FROM_ANKLE = 0.5;

    /** Pedal axle to the sole of the foot: pedal body, cleat and shoe sole (mm). Assumption. */
    private const PEDAL_STACK_MM = 20.0;

    /**
     * Seated buttock–knee length over the thigh segment (hip joint to knee joint): Winter's thigh
     * (0.245 of stature) over the ANSUR II mean buttock–knee length (0.35 of stature).
     */
    private const THIGH_OVER_BUTTOCK_KNEE = 0.245 / 0.35;

    /** A measured thigh may move the split between thigh and shank by this share at most. */
    private const THIGH_LIMIT = 0.12;

    /** Hip joint centre above the saddle top while seated (mm). Calibrated, see class comment. */
    public const HIP_ABOVE_SADDLE_MM = 17.0;

    /**
     * Knee flexion target for this rider. Less flexible riders and new riders get a slightly
     * bent-er knee (a lower saddle), still inside the study's one-standard-deviation range.
     *
     * @param array<string, mixed> $rider from FitAnalysisService::rider()
     */
    public static function kneeTarget(array $rider): float
    {
        $deg = self::KNEE_FLEXION_DEG;
        $deg += match ($rider['flexibility'] ?? 'medium') {
            'low' => 3.0,
            'high' => -2.0,
            default => 0.0,
        };
        if (($rider['experience'] ?? 'some') === 'new') {
            $deg += 2.0;
        }
        return min($deg, self::KNEE_FLEXION_DEG + 7.0);
    }

    /**
     * Saddle height (BB centre to saddle top along the seat angle, mm) that gives the target knee angle.
     *
     * @param array<string, mixed> $rider from FitAnalysisService::rider()
     * @return array{saddle_height_mm: float, knee_flexion_deg: float, ankle_deg: float, foot_angle_deg: float}
     */
    public static function saddleHeight(array $rider, float $crankMm, float $seatAngleDeg, ?float $kneeDeg = null): array
    {
        $kneeDeg ??= self::kneeTarget($rider);
        $inseam = $rider['inseam_cm'] * 10;
        $lo = 0.70 * $inseam;
        $hi = 1.10 * $inseam;
        // Knee flexion falls as the saddle goes up: bisect on saddle height.
        $state = null;
        for ($i = 0; $i < 40; $i++) {
            $mid = ($lo + $hi) / 2;
            $state = self::legAt($rider, $crankMm, $seatAngleDeg, $mid);
            if ($state === null || $state['knee'] < $kneeDeg) {
                $hi = $mid; // leg too straight (or cannot reach): lower the saddle
            } else {
                $lo = $mid;
            }
        }
        $sh = ($lo + $hi) / 2;
        $state = self::legAt($rider, $crankMm, $seatAngleDeg, $sh);
        return [
            'saddle_height_mm' => $sh,
            'knee_flexion_deg' => $state['knee'] ?? $kneeDeg,
            'ankle_deg' => $state['ankle'] ?? self::ANKLE_DEG,
            'foot_angle_deg' => $state['foot'] ?? 0.0,
        ];
    }

    /**
     * Knee flexion at 6 o'clock (static, natural ankle) for a saddle height the rider already rides,
     * so a report can say how far it is from the target. Null when the leg cannot reach the pedal.
     */
    public static function kneeFlexionAt(array $rider, float $crankMm, float $seatAngleDeg, float $saddleHeight): ?float
    {
        $state = self::legAt($rider, $crankMm, $seatAngleDeg, $saddleHeight);
        return $state === null ? null : $state['knee'];
    }

    /**
     * Leg posture at 6 o'clock for one saddle height: the foot angle is solved so that the ankle holds
     * ANKLE_DEG, then the knee angle follows. Null when the leg cannot reach the pedal.
     *
     * @return array{knee: float, ankle: float, foot: float}|null
     */
    private static function legAt(array $rider, float $crankMm, float $seatAngleDeg, float $saddleHeight): ?array
    {
        $stature = $rider['height_cm'] * 10;
        $leg = $rider['inseam_cm'] * 10 * self::LEG_OVER_INSEAM;
        $thigh = $leg * (self::W_HIP - self::W_KNEE) / self::W_HIP;
        $shank = $leg * (self::W_KNEE - self::W_ANKLE) / self::W_HIP;
        $ankleH = $leg * self::W_ANKLE / self::W_HIP;
        // A measured thigh changes how the same leg length splits between thigh and shank.
        if (!empty($rider['thigh_length_cm'])) {
            $measured = $rider['thigh_length_cm'] * 10 * self::THIGH_OVER_BUTTOCK_KNEE;
            $own = max($thigh * (1 - self::THIGH_LIMIT), min($thigh * (1 + self::THIGH_LIMIT), $measured));
            $shank += $thigh - $own;
            $thigh = $own;
        }
        $ball = $stature * self::W_FOOT * self::BALL_FROM_ANKLE;

        $sta = deg2rad($seatAngleDeg);
        $hipX = -$saddleHeight * cos($sta);
        $hipY = $saddleHeight * sin($sta) + self::HIP_ABOVE_SADDLE_MM;
        $ballX = 0.0;
        $ballY = -$crankMm - self::PEDAL_STACK_MM;

        // Ankle angle grows as the heel rises; bisect on the sole angle (degrees, heel up positive).
        $lo = -30.0;
        $hi = 60.0;
        $pose = null;
        for ($i = 0; $i < 40; $i++) {
            $f = ($lo + $hi) / 2;
            $pose = self::pose($f, $ballX, $ballY, $ball, $ankleH, $hipX, $hipY, $thigh, $shank);
            if ($pose === null) {
                $lo = $f; // ankle too far from the hip: lift the heel
                continue;
            }
            if ($pose['ankle'] < self::ANKLE_DEG) {
                $lo = $f;
            } else {
                $hi = $f;
            }
        }
        $pose = self::pose(($lo + $hi) / 2, $ballX, $ballY, $ball, $ankleH, $hipX, $hipY, $thigh, $shank);
        if ($pose === null || abs($pose['ankle'] - self::ANKLE_DEG) > 1.0) {
            return null;
        }
        return $pose;
    }

    /** @return array{knee: float, ankle: float, foot: float}|null */
    private static function pose(float $footDeg, float $bx, float $by, float $ball, float $ankleH,
        float $hx, float $hy, float $thigh, float $shank): ?array
    {
        $f = deg2rad($footDeg);
        // From the ball of the foot back along the sole, then up to the ankle joint.
        $ax = $bx - $ball * cos($f) + $ankleH * sin($f);
        $ay = $by + $ball * sin($f) + $ankleH * cos($f);
        $d = hypot($hx - $ax, $hy - $ay);
        if ($d >= $thigh + $shank || $d <= abs($thigh - $shank)) {
            return null;
        }
        $knee = 180.0 - rad2deg(acos(($thigh ** 2 + $shank ** 2 - $d ** 2) / (2 * $thigh * $shank)));
        // Knee joint sits in front of the hip-ankle line.
        $base = atan2($hy - $ay, $hx - $ax);
        $alpha = acos(($shank ** 2 + $d ** 2 - $thigh ** 2) / (2 * $shank * $d));
        $kx = $ax + $shank * cos($base - $alpha);
        $ky = $ay + $shank * sin($base - $alpha);
        $v1 = [$kx - $ax, $ky - $ay];
        $v2 = [$bx - $ax, $by - $ay];
        $cos = ($v1[0] * $v2[0] + $v1[1] * $v2[1]) / (hypot(...$v1) * hypot(...$v2));
        $ankle = rad2deg(acos(max(-1.0, min(1.0, $cos))));
        return ['knee' => $knee, 'ankle' => $ankle, 'foot' => $footDeg];
    }
}

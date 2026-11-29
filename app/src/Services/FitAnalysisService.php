<?php

namespace App\Services;

use App\Models\BikeModel;
use App\Models\BodyMeasurementModel;

/**
 * Shared fit scoring for compare and ranking (reuses WD1 formulas).
 */
class FitAnalysisService
{
    public function calculateFitScore(BikeModel $bike, BodyMeasurementModel $measurement): float
    {
        if (!$bike->stack_mm || !$bike->reach_mm) {
            return 0;
        }

        $idealStack = $measurement->height_cm * 3.4;
        $idealReach = $measurement->arm_span_cm * 2.2;

        $stackDiff = abs($bike->stack_mm - $idealStack);
        $reachDiff = abs($bike->reach_mm - $idealReach);

        $score = 100 - (($stackDiff + $reachDiff) / 20);
        return max(0, min(100, $score));
    }

    /**
     * WD1 compare heuristic: stack+reach sum vs height-based estimate.
     *
     * @return array{bike1_fit_score: float, bike2_fit_score: float, better_fit: string}
     */
    public function simpleTwoBikeFit(BikeModel $bike1, BikeModel $bike2, BodyMeasurementModel $measurement): array
    {
        $idealStackReach = $measurement->height_cm * 10;

        // A bike without published stack or reach cannot be scored: it gets 0 and never wins.
        $fit1 = ($bike1->stack_mm && $bike1->reach_mm)
            ? abs($bike1->stack_mm + $bike1->reach_mm - $idealStackReach) : INF;
        $fit2 = ($bike2->stack_mm && $bike2->reach_mm)
            ? abs($bike2->stack_mm + $bike2->reach_mm - $idealStackReach) : INF;

        return [
            'bike1_fit_score' => is_finite($fit1) ? round(max(0, 100 - ($fit1 / 10)), 1) : 0.0,
            'bike2_fit_score' => is_finite($fit2) ? round(max(0, 100 - ($fit2 / 10)), 1) : 0.0,
            'better_fit' => $fit1 < $fit2 ? 'bike1' : 'bike2',
        ];
    }

    /**
     * Premium: extra detail for UI (stack/reach deltas vs ideal).
     *
     * @return array<string, mixed>
     */
    public function advancedFitDetail(BikeModel $bike, BodyMeasurementModel $measurement): array
    {
        $idealStack = round($measurement->height_cm * 3.4, 1);
        $idealReach = round($measurement->arm_span_cm * 2.2, 1);
        $stack = $bike->stack_mm ?? 0;
        $reach = $bike->reach_mm ?? 0;

        return [
            'ideal_stack_mm' => $idealStack,
            'ideal_reach_mm' => $idealReach,
            'stack_delta_mm' => round($stack - $idealStack, 1),
            'reach_delta_mm' => round($reach - $idealReach, 1),
            'notes' => $this->buildSetupNotes($bike, $measurement, $idealStack, $idealReach),
        ];
    }

    private function buildSetupNotes(
        BikeModel $bike,
        BodyMeasurementModel $measurement,
        float $idealStack,
        float $idealReach
    ): array {
        $notes = [];
        $stack = $bike->stack_mm ?? 0;
        $reach = $bike->reach_mm ?? 0;

        if ($stack < $idealStack - 5) {
            $notes[] = 'Stack is lower than ideal: consider more spacers or a taller headset cover.';
        } elseif ($stack > $idealStack + 5) {
            $notes[] = 'Stack is higher than ideal: fewer spacers or a lower-stack stem may help.';
        }

        if ($reach < $idealReach - 5) {
            $notes[] = 'Reach is short: a longer stem (10–20 mm) is a common fix.';
        } elseif ($reach > $idealReach + 5) {
            $notes[] = 'Reach is long: a shorter stem or compact bar can reduce strain.';
        }

        if (($measurement->inseam_cm ?? 0) > 0 && $stack > 0) {
            $notes[] = 'Cross-check saddle height using inseam-based methods on the bike.';
        }

        if ($notes === []) {
            $notes[] = 'Geometry is close to the estimated ideal window for your measurements.';
        }

        return $notes;
    }
}

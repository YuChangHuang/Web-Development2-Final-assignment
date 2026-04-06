<?php

namespace App\Services;

use App\Models\BodyMeasurementModel;

/**
 * Tyre pressure logic extracted from WD1 TyrePressureApiController.
 */
class TyrePressureCalculator
{
    /**
     * @return array<string, mixed>
     */
    public function calculate(
        BodyMeasurementModel $measurement,
        float $tyreWidth,
        string $terrain,
        string $tyreBrand
    ): array {
        $riderWeight = null;
        $isEstimated = false;
        if (isset($measurement->weight_kg) && $measurement->weight_kg > 0) {
            $riderWeight = (float) $measurement->weight_kg;
            $isEstimated = false;
        } else {
            $riderWeight = $this->estimateWeight($measurement);
            $isEstimated = true;
        }

        $basePressure = 80;
        $weightFactor = ($riderWeight - 70) * 0.5;
        $widthFactor = ($tyreWidth - 25) * 2;

        $terrainFactors = [
            'road' => 0,
            'gravel' => -10,
            'mountain' => -20,
        ];
        $terrainAdjustment = $terrainFactors[$terrain] ?? 0;

        $brandAdjustments = [
            'Continental' => 2,
            'Schwalbe' => -1,
            'Vittoria' => 0,
            'Michelin' => 1,
            'Pirelli' => 1,
            'Maxxis' => -2,
            'Hutchinson' => 0,
            'Bontrager' => 0,
            'Specialized' => -1,
            'Goodyear' => 0,
        ];
        $brandAdjustment = $brandAdjustments[$tyreBrand] ?? 0;

        $frontPressure = max(40, min(120, $basePressure + $weightFactor - $widthFactor + $terrainAdjustment + $brandAdjustment));
        $rearPressure = $frontPressure + 5;

        return [
            'rider_weight_kg' => round($riderWeight, 1),
            'rider_weight_estimated' => $isEstimated,
            'tyre_width_mm' => $tyreWidth,
            'tyre_brand' => $tyreBrand !== '' ? $tyreBrand : 'Standard',
            'terrain' => $terrain,
            'front_pressure_psi' => round($frontPressure, 1),
            'rear_pressure_psi' => round($rearPressure, 1),
            'front_pressure_bar' => round($frontPressure * 0.0689476, 2),
            'rear_pressure_bar' => round($rearPressure * 0.0689476, 2),
        ];
    }

    /**
     * Guest mode: approximate weight from height only (BMI-style estimate).
     */
    public function calculateForGuestWeight(
        float $riderWeightKg,
        float $tyreWidth,
        string $terrain,
        string $tyreBrand
    ): array {
        $fake = new BodyMeasurementModel();
        $fake->height_cm = 175;
        $fake->weight_kg = $riderWeightKg;
        $result = $this->calculate($fake, $tyreWidth, $terrain, $tyreBrand);
        $result['rider_weight_estimated'] = false;
        $result['rider_weight_kg'] = round($riderWeightKg, 1);
        return $result;
    }

    private function estimateWeight(BodyMeasurementModel $measurement): float
    {
        $heightM = $measurement->height_cm / 100;
        return $heightM * $heightM * 22;
    }

    /**
     * @return string[]
     */
    public function premiumTips(float $frontPsi, string $terrain): array
    {
        $tips = [
            'Check pressure when tyres are cold (before the ride).',
            'For wet roads, reduce about 5–10 psi vs dry for more grip.',
        ];
        if ($terrain === 'gravel' || $terrain === 'mountain') {
            $tips[] = 'Lower pressure increases comfort; watch for rim strikes on rough sections.';
        }
        if ($frontPsi < 70) {
            $tips[] = 'Lower pressures roll slower on smooth asphalt — bump pressure slightly for fast group rides.';
        }
        return $tips;
    }
}

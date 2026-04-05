<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Services\IBikeService;
use App\Services\BikeService;
use App\Services\IBodyMeasurementService;
use App\Services\BodyMeasurementService;
use App\Framework\Session;

class TyrePressureApiController extends BaseController
{
    private IBikeService $bikeService;
    private IBodyMeasurementService $bodyMeasurementService;

    public function __construct()
    {
        $this->bikeService = new BikeService();
        $this->bodyMeasurementService = new BodyMeasurementService();
    }

    public function calculate($vars = [])
    {
        $userId = Session::getUserId();
        if (!$userId) {
            $this->jsonResponse(['error' => 'Authentication required'], 401);
        }

        $measurement = $this->bodyMeasurementService->getByUserId($userId);
        if (!$measurement) {
            $this->jsonResponse(['error' => 'Body measurements not found'], 404);
        }

        $bikeId = (int)($_GET['bike_id'] ?? 0);
        $tyreWidth = (float)($_GET['tyre_width'] ?? 25);
        $terrain = $_GET['terrain'] ?? 'road';
        $tyreBrand = $_GET['tyre_brand'] ?? '';

        if ($bikeId) {
            $bike = $this->bikeService->findById($bikeId);
            if (!$bike) {
                $this->jsonResponse(['error' => 'Bike not found'], 404);
            }
        }

        $riderWeight = null;
        $isEstimated = false;
        if (isset($measurement->weight_kg) && $measurement->weight_kg > 0) {
            $riderWeight = $measurement->weight_kg;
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

        $this->jsonResponse([
            'rider_weight_kg' => round($riderWeight, 1),
            'rider_weight_estimated' => $isEstimated,
            'tyre_width_mm' => $tyreWidth,
            'tyre_brand' => $tyreBrand ?: 'Standard',
            'terrain' => $terrain,
            'front_pressure_psi' => round($frontPressure, 1),
            'rear_pressure_psi' => round($rearPressure, 1),
            'front_pressure_bar' => round($frontPressure * 0.0689476, 2),
            'rear_pressure_bar' => round($rearPressure * 0.0689476, 2),
        ]);
    }

    private function estimateWeight($measurement): float
    {
        $heightM = $measurement->height_cm / 100;
        return $heightM * $heightM * 22;
    }
}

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
        $tyreWidth = (float)($_GET['tyre_width'] ?? 25); // Default 25mm
        $terrain = $_GET['terrain'] ?? 'road'; // road, gravel, mountain

        if ($bikeId) {
            $bike = $this->bikeService->findById($bikeId);
            if (!$bike) {
                $this->jsonResponse(['error' => 'Bike not found'], 404);
            }
        }

        // Calculate tyre pressure based on rider weight and tyre width
        // Formula: Base pressure + (rider_weight_factor) - (tyre_width_factor)
        $riderWeight = $this->estimateWeight($measurement);
        $basePressure = 80; // PSI base for road
        
        $weightFactor = ($riderWeight - 70) * 0.5; // 0.5 PSI per kg above 70kg
        $widthFactor = ($tyreWidth - 25) * 2; // 2 PSI less per mm wider
        
        $terrainFactors = [
            'road' => 0,
            'gravel' => -10,
            'mountain' => -20,
        ];
        $terrainAdjustment = $terrainFactors[$terrain] ?? 0;

        $frontPressure = max(40, min(120, $basePressure + $weightFactor - $widthFactor + $terrainAdjustment));
        $rearPressure = $frontPressure + 5; // Rear typically 5 PSI higher

        $this->jsonResponse([
            'rider_weight_kg' => round($riderWeight, 1),
            'tyre_width_mm' => $tyreWidth,
            'terrain' => $terrain,
            'front_pressure_psi' => round($frontPressure, 1),
            'rear_pressure_psi' => round($rearPressure, 1),
            'front_pressure_bar' => round($frontPressure * 0.0689476, 2),
            'rear_pressure_bar' => round($rearPressure * 0.0689476, 2),
        ]);
    }

    private function estimateWeight($measurement): float
    {
        // Rough estimate based on height and build
        // BMI estimate: height in meters squared * 22 (healthy BMI)
        $heightM = $measurement->height_cm / 100;
        return $heightM * $heightM * 22;
    }
}

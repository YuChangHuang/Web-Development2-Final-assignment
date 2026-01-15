<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Services\IBikeService;
use App\Services\BikeService;
use App\Services\IBodyMeasurementService;
use App\Services\BodyMeasurementService;
use App\Framework\Session;

class RankingApiController extends BaseController
{
    private IBikeService $bikeService;
    private IBodyMeasurementService $bodyMeasurementService;

    public function __construct()
    {
        $this->bikeService = new BikeService();
        $this->bodyMeasurementService = new BodyMeasurementService();
    }

    public function ranking($vars = [])
    {
        $userId = Session::getUserId();
        if (!$userId) {
            $this->jsonResponse(['error' => 'Authentication required'], 401);
        }

        $measurement = $this->bodyMeasurementService->getByUserId($userId);
        if (!$measurement) {
            $this->jsonResponse(['error' => 'Body measurements not found. Please add your measurements first.'], 404);
        }

        $bikes = $this->bikeService->getAll();
        $rankings = [];

        foreach ($bikes as $bike) {
            $fitScore = $this->calculateFitScore($bike, $measurement);
            $rankings[] = [
                'id' => $bike->id,
                'brand' => $bike->brand,
                'model' => $bike->model,
                'year' => $bike->year,
                'frame_size' => $bike->frame_size,
                'fit_score' => round($fitScore, 2),
            ];
        }

        // Sort by fit score descending
        usort($rankings, function($a, $b) {
            return $b['fit_score'] <=> $a['fit_score'];
        });

        $this->jsonResponse($rankings);
    }

    private function calculateFitScore($bike, $measurement): float
    {
        if (!$bike->stack_mm || !$bike->reach_mm) {
            return 0;
        }

        // Calculate ideal stack and reach based on body measurements
        $idealStack = $measurement->height_cm * 3.4; // Rough estimate
        $idealReach = $measurement->arm_span_cm * 2.2; // Rough estimate

        $stackDiff = abs($bike->stack_mm - $idealStack);
        $reachDiff = abs($bike->reach_mm - $idealReach);

        // Calculate fit score (lower difference = higher score)
        $score = 100 - (($stackDiff + $reachDiff) / 20);
        return max(0, min(100, $score));
    }
}

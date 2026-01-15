<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Services\IBikeService;
use App\Services\BikeService;
use App\Services\IBodyMeasurementService;
use App\Services\BodyMeasurementService;
use App\Framework\Session;

class CompareApiController extends BaseController
{
    private IBikeService $bikeService;
    private IBodyMeasurementService $bodyMeasurementService;

    public function __construct()
    {
        $this->bikeService = new BikeService();
        $this->bodyMeasurementService = new BodyMeasurementService();
    }

    public function compare($vars = [])
    {
        $bikeId1 = (int)($_GET['bike1'] ?? 0);
        $bikeId2 = (int)($_GET['bike2'] ?? 0);

        if (!$bikeId1 || !$bikeId2) {
            $this->jsonResponse(['error' => 'Both bike IDs are required'], 400);
        }

        $bike1 = $this->bikeService->findById($bikeId1);
        $bike2 = $this->bikeService->findById($bikeId2);

        if (!$bike1 || !$bike2) {
            $this->jsonResponse(['error' => 'One or both bikes not found'], 404);
        }

        $userId = Session::getUserId();
        $measurement = $userId ? $this->bodyMeasurementService->getByUserId($userId) : null;

        $comparison = [
            'bike1' => [
                'id' => $bike1->id,
                'brand' => $bike1->brand,
                'model' => $bike1->model,
                'stack_mm' => $bike1->stack_mm,
                'reach_mm' => $bike1->reach_mm,
                'head_tube_angle' => $bike1->head_tube_angle,
                'seat_tube_angle' => $bike1->seat_tube_angle,
                'chainstay_length_mm' => $bike1->chainstay_length_mm,
                'wheelbase_mm' => $bike1->wheelbase_mm,
                'image_url' => $bike1->image_url,
            ],
            'bike2' => [
                'id' => $bike2->id,
                'brand' => $bike2->brand,
                'model' => $bike2->model,
                'stack_mm' => $bike2->stack_mm,
                'reach_mm' => $bike2->reach_mm,
                'head_tube_angle' => $bike2->head_tube_angle,
                'seat_tube_angle' => $bike2->seat_tube_angle,
                'chainstay_length_mm' => $bike2->chainstay_length_mm,
                'wheelbase_mm' => $bike2->wheelbase_mm,
                'image_url' => $bike2->image_url,
            ],
            'differences' => [
                'stack_mm' => ($bike1->stack_mm ?? 0) - ($bike2->stack_mm ?? 0),
                'reach_mm' => ($bike1->reach_mm ?? 0) - ($bike2->reach_mm ?? 0),
                'head_tube_angle' => ($bike1->head_tube_angle ?? 0) - ($bike2->head_tube_angle ?? 0),
                'seat_tube_angle' => ($bike1->seat_tube_angle ?? 0) - ($bike2->seat_tube_angle ?? 0),
            ],
        ];

        if ($measurement) {
            $comparison['fit_analysis'] = $this->calculateFitAnalysis($bike1, $bike2, $measurement);
        }

        $this->jsonResponse($comparison);
    }

    private function calculateFitAnalysis($bike1, $bike2, $measurement): array
    {
        // Simple fit analysis based on stack and reach
        $stackReach1 = ($bike1->stack_mm ?? 0) + ($bike1->reach_mm ?? 0);
        $stackReach2 = ($bike2->stack_mm ?? 0) + ($bike2->reach_mm ?? 0);
        
        $idealStackReach = $measurement->height_cm * 10; // Rough estimate
        
        $fit1 = abs($stackReach1 - $idealStackReach);
        $fit2 = abs($stackReach2 - $idealStackReach);
        
        return [
            'bike1_fit_score' => max(0, 100 - ($fit1 / 10)),
            'bike2_fit_score' => max(0, 100 - ($fit2 / 10)),
            'better_fit' => $fit1 < $fit2 ? 'bike1' : 'bike2',
        ];
    }
}

<?php

namespace App\Controllers\Api;

use App\Services\BikeService;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\PremiumHelper;

class CompareApiController extends ApiController
{
    private BikeService $bikeService;
    private BodyMeasurementService $bodyMeasurementService;
    private FitAnalysisService $fitAnalysis;

    public function __construct()
    {
        parent::__construct();
        $this->bikeService = new BikeService();
        $this->bodyMeasurementService = new BodyMeasurementService();
        $this->fitAnalysis = new FitAnalysisService();
    }

    public function compare($vars = []): void
    {
        $idsRaw = $_GET['ids'] ?? '';
        $parts = array_filter(array_map('trim', explode(',', (string) $idsRaw)));
        $ids = array_map('intval', $parts);
        $ids = array_values(array_unique(array_filter($ids, fn ($x) => $x > 0)));

        if (count($ids) < 2 || count($ids) > 3) {
            $this->jsonError('Provide 2–3 bike ids as ids=1,2,3', 400);
        }

        $bikes = [];
        foreach ($ids as $id) {
            $b = $this->bikeService->findById($id);
            if ($b === null) {
                $this->jsonError('Bike not found: ' . $id, 404);
            }
            $bikes[] = $b;
        }

        $user = $this->optionalUser();
        $measurement = $user ? $this->bodyMeasurementService->getByUserId((int) $user->id) : null;
        $premium = $user !== null && PremiumHelper::isPremium($user);

        $bikePayload = [];
        foreach ($bikes as $b) {
            $bikePayload[] = [
                'id' => $b->id,
                'brand' => $b->brand,
                'model' => $b->model,
                'category' => $b->category ?? 'road',
                'stack_mm' => $b->stack_mm,
                'reach_mm' => $b->reach_mm,
                'head_tube_angle' => $b->head_tube_angle,
                'seat_tube_angle' => $b->seat_tube_angle,
                'chainstay_length_mm' => $b->chainstay_length_mm,
                'wheelbase_mm' => $b->wheelbase_mm,
                'image_url' => $b->image_url,
            ];
        }

        $diff = [];
        if (count($bikes) === 2) {
            $a = $bikes[0];
            $b = $bikes[1];
            $diff = [
                'stack_mm' => (int) (($a->stack_mm ?? 0) - ($b->stack_mm ?? 0)),
                'reach_mm' => (int) (($a->reach_mm ?? 0) - ($b->reach_mm ?? 0)),
                'head_tube_angle' => round(($a->head_tube_angle ?? 0) - ($b->head_tube_angle ?? 0), 1),
                'seat_tube_angle' => round(($a->seat_tube_angle ?? 0) - ($b->seat_tube_angle ?? 0), 1),
            ];
        }

        $out = [
            'bikes' => $bikePayload,
            'differences' => $diff,
        ];

        // Fit scores use the first two bikes when 2–3 bikes are compared (same table order as columns).
        if ($measurement !== null && count($bikes) >= 2) {
            $simple = $this->fitAnalysis->simpleTwoBikeFit($bikes[0], $bikes[1], $measurement);
            $out['fit_analysis'] = [
                'bike1_fit_score' => round($simple['bike1_fit_score'], 1),
                'bike2_fit_score' => round($simple['bike2_fit_score'], 1),
                'better_fit' => $simple['better_fit'],
            ];
            if (count($bikes) === 3) {
                $out['fit_analysis']['three_bikes_note'] =
                    'Fit scores compare the first two bikes in your selection (columns 1 & 2).';
            }
            if ($premium) {
                $out['fit_analysis']['advanced'] = [
                    'bike1' => $this->fitAnalysis->advancedFitDetail($bikes[0], $measurement),
                    'bike2' => $this->fitAnalysis->advancedFitDetail($bikes[1], $measurement),
                ];
            } else {
                $out['fit_analysis']['advanced'] = null;
                $out['fit_analysis']['advanced_locked'] = true;
                $out['fit_analysis']['upgrade_hint'] = 'Premium unlocks detailed stack/reach deltas and setup notes.';
            }
        } elseif ($measurement === null && $user !== null) {
            $out['fit_analysis'] = null;
            $out['fit_hint'] = 'Add body measurements to see a basic fit comparison.';
        } elseif ($user === null) {
            $out['fit_analysis'] = null;
            $out['fit_hint'] = 'Log in and add body measurements to see fit scoring.';
        }

        $this->jsonResponse($out);
    }
}

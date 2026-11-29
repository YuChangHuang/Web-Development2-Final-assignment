<?php

namespace App\Controllers\Api;

use App\Services\AffiliateService;
use App\Services\BikeService;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\PremiumHelper;

class RankingApiController extends ApiController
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

    public function ranking($vars = []): void
    {
        $user = $this->requireAuthUser();
        $measurement = $this->bodyMeasurementService->getByUserId((int) $user->id);
        if ($measurement === null) {
            $this->jsonError('Body measurements not found. Please add your measurements first.', 404);
        }

        $premium = PremiumHelper::isPremium($user);
        $bikes = $this->bikeService->getAll();
        $affiliate = new AffiliateService();
        $offers = $affiliate->allOffersByModel();
        $rankings = [];

        foreach ($bikes as $bike) {
            $fitScore = $this->fitAnalysis->calculateFitScore($bike, $measurement);
            $row = [
                'id' => $bike->id,
                'brand' => $bike->brand,
                'model' => $bike->model,
                'category' => $bike->category ?? 'road',
                'year' => $bike->year,
                'frame_size' => $bike->frame_size,
                'fit_score' => round($fitScore, 2),
                'offers' => $affiliate->pick($offers, $bike->brand, $bike->model, (int) $bike->id, 'ranking'),
            ];
            if ($premium) {
                $row['advanced'] = $this->fitAnalysis->advancedFitDetail($bike, $measurement);
            }
            $rankings[] = $row;
        }

        usort($rankings, static function ($a, $b) {
            return $b['fit_score'] <=> $a['fit_score'];
        });

        $this->jsonResponse([
            'data' => $rankings,
            'meta' => [
                'premium' => $premium,
                'advanced_columns' => $premium,
            ],
        ]);
    }
}

<?php

namespace App\Controllers\Api;

use App\Services\AffiliateService;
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
        // Guests can send their measurements along (height_cm, inseam_cm, ...); otherwise use the saved ones.
        $guestRider = isset($_GET['height_cm']) && $_GET['height_cm'] !== '';
        $measurement = $guestRider ? null : ($user ? $this->bodyMeasurementService->getByUserId((int) $user->id) : null);
        $rider = $guestRider ? $this->riderFromRequest($_GET, $user) : ($measurement ? FitAnalysisService::rider($measurement) : null);
        $premium = $user !== null && PremiumHelper::isPremium($user);

        $affiliate = new AffiliateService();
        $bikePayload = [];
        foreach ($bikes as $b) {
            $bikePayload[] = [
                'id' => $b->id,
                'brand' => $b->brand,
                'model' => $b->model,
                'category' => $b->category ?? 'road',
                'year' => $b->year,
                'frame_size' => $b->frame_size,
                'stack_mm' => $b->stack_mm,
                'reach_mm' => $b->reach_mm,
                'head_tube_angle' => $b->head_tube_angle,
                'seat_tube_angle' => $b->seat_tube_angle,
                'chainstay_length_mm' => $b->chainstay_length_mm,
                'wheelbase_mm' => $b->wheelbase_mm,
                'image_url' => $b->image_url,
                'source_url' => $b->source_url,
                'data_note' => $b->data_note,
                'checked_on' => $b->checked_on,
                'offers' => $affiliate->offersForModel($b->brand, $b->model, (int) $b->id, 'compare'),
            ];
        }

        $diff = [];
        if (count($bikes) === 2) {
            $a = $bikes[0];
            $b = $bikes[1];
            // null when either bike has no published value, so the page shows N/A instead of a fake number
            $diff = [
                'stack_mm' => self::difference($a->stack_mm, $b->stack_mm, 0),
                'reach_mm' => self::difference($a->reach_mm, $b->reach_mm, 0),
                'head_tube_angle' => self::difference($a->head_tube_angle, $b->head_tube_angle, 1),
                'seat_tube_angle' => self::difference($a->seat_tube_angle, $b->seat_tube_angle, 1),
            ];
        }

        $out = [
            'bikes' => $bikePayload,
            'differences' => $diff,
        ];

        // Every compared bike is scored with the same method, the third one too.
        if ($rider !== null) {
            $fits = [];
            foreach ($bikes as $b) {
                $fit = $this->fitAnalysis->evaluate($b, $rider);
                $row = [
                    'bike_id' => $b->id,
                    'fit_score' => $fit['score'],
                    'verdict' => $fit['verdict'],
                    'reasons' => $fit['reasons'],
                ];
                if ($premium) {
                    $row['setup'] = RankingApiController::setup($fit);
                }
                $fits[] = $row;
            }
            $scored = array_filter($fits, static fn ($f) => $f['fit_score'] !== null);
            usort($scored, static fn ($x, $y) => FitAnalysisService::compareFits(
                ['verdict' => $x['verdict'], 'score' => $x['fit_score']],
                ['verdict' => $y['verdict'], 'score' => $y['fit_score']]
            ));
            $out['fit_analysis'] = [
                'bikes' => $fits,
                'best_fit_bike_id' => $scored === [] ? null : $scored[0]['bike_id'],
                'premium' => $premium,
            ];
            if (!$premium) {
                $out['fit_analysis']['upgrade_hint'] = 'The personal sizing report adds stem, spacer, saddle height and bar width for each bike.';
            }
        } elseif ($user !== null) {
            $out['fit_analysis'] = null;
            $out['fit_hint'] = 'Add body measurements to see how each bike fits you.';
        } else {
            $out['fit_analysis'] = null;
            $out['fit_hint'] = 'Add your body measurements to see how each bike fits you.';
        }

        $this->jsonResponse($out);
    }

    private static function difference(int|float|null $a, int|float|null $b, int $decimals): int|float|null
    {
        if ($a === null || $b === null) {
            return null;
        }
        $d = round((float) $a - (float) $b, $decimals);
        return $decimals === 0 ? (int) $d : $d;
    }
}

<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Services\AffiliateService;
use App\Services\BikeService;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\PremiumHelper;

class RankingApiController extends ApiController
{
    private const DISCIPLINES = ['road', 'gravel', 'mtb'];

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

    /**
     * GET /api/ranking?discipline=road|gravel|mtb       uses the saved measurements (login needed)
     * POST /api/ranking {discipline, height_cm, ...}    uses the measurements sent (works for guests too)
     * The best one or two sizes of every model in that discipline, best fit first.
     */
    public function ranking($vars = []): void
    {
        $user = $this->optionalUser();
        $body = $_SERVER['REQUEST_METHOD'] === 'POST' ? JsonInput::parseBody() : $_GET;
        $rider = $this->riderFromRequest($body, $user);

        $discipline = (string) ($body['discipline'] ?? 'road');
        if (!in_array($discipline, self::DISCIPLINES, true)) {
            $discipline = 'road';
        }

        $premium = $user !== null && PremiumHelper::isPremium($user);
        $bikes = array_values(array_filter(
            $this->bikeService->getAll(),
            static fn ($b) => FitAnalysisService::discipline($b->category ?? 'road') === $discipline
        ));

        $affiliate = new AffiliateService();
        $offers = $affiliate->allOffersByModel();
        $rankings = [];
        foreach ($this->fitAnalysis->rankModels($bikes, $rider) as $row) {
            $bike = $row['bike'];
            $fit = $row['fit'];
            $out = [
                'id' => $bike->id,
                'brand' => $bike->brand,
                'model' => $bike->model,
                'category' => $bike->category ?? 'road',
                'year' => $bike->year,
                'frame_size' => $bike->frame_size,
                'image_url' => $bike->image_url,
                'fit_score' => $fit['score'],
                'verdict' => $fit['verdict'],
                'reasons' => $fit['reasons'],
                'offers' => $affiliate->pick($offers, $bike->brand, $bike->model, (int) $bike->id, 'ranking'),
            ];
            if ($premium) {
                $out['setup'] = self::setup($fit);
            }
            $rankings[] = $out;
        }

        $this->jsonResponse([
            'data' => $rankings,
            'meta' => [
                'premium' => $premium,
                'discipline' => $discipline,
                'riding_style' => $rider['riding_style'],
                'flexibility' => $rider['flexibility'],
                'experience' => $rider['experience'],
                'pain' => $rider['pain'],
                'tips' => FitAnalysisService::riderTips($rider),
            ],
        ]);
    }

    /**
     * GET /api/fit/bike/{id}            saved measurements (login needed)
     * POST /api/fit/bike/{id} {height_cm, ...}  measurements sent (guests too)
     * How every size of this bike's model fits, and which size is best. Used on the bike page.
     */
    public function bikeFit($vars = []): void
    {
        $bike = $this->bikeService->findById((int) ($vars['id'] ?? 0));
        if ($bike === null) {
            $this->jsonError('Bike not found', 404);
        }
        $user = $this->optionalUser();
        $body = $_SERVER['REQUEST_METHOD'] === 'POST' ? JsonInput::parseBody() : $_GET;
        $rider = $this->riderFromRequest($body, $user);

        $sizes = $this->bikeService->findAllByBrandAndModel($bike->brand, $bike->model) ?: [$bike];
        $best = $this->fitAnalysis->bestSize($sizes, $rider);
        $out = [];
        foreach ($sizes as $s) {
            $fit = $this->fitAnalysis->evaluate($s, $rider);
            $out[] = [
                'id' => $s->id,
                'frame_size' => $s->frame_size,
                'fit_score' => $fit['score'],
                'verdict' => $fit['verdict'],
                'reasons' => $fit['reasons'],
            ];
        }
        $this->jsonResponse([
            'data' => [
                'best_id' => $best ? $best['bike']->id : null,
                'best_size' => $best ? $best['bike']->frame_size : null,
                'best_verdict' => $best ? $best['fit']['verdict'] : null,
                'sizes' => $out,
            ],
        ]);
    }

    /** Setup numbers for a fit result (premium). */
    public static function setup(array $fit): ?array
    {
        if ($fit['score'] === null) {
            return null;
        }
        return [
            'stem_mm' => $fit['stem_mm'],
            'spacers_mm' => $fit['spacers_mm'],
            'saddle_height_mm' => $fit['saddle_height_mm'],
            'bar_width_mm' => $fit['bar_width_mm'],
            'saddle_setback_mm' => $fit['saddle_setback_mm'],
            'crank_length_mm' => $fit['crank_length_mm'],
            'miss_mm' => $fit['miss_mm'],
        ];
    }
}

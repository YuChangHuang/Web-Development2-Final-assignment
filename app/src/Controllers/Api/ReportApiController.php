<?php

namespace App\Controllers\Api;

use App\Models\BikeModel;
use App\Models\BodyMeasurementModel;
use App\Repositories\FitReportRepository;
use App\Repositories\PremiumRepository;
use App\Services\BikeService;
use App\Services\BikeParts;
use App\Services\BikeSetupAudit;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\MyBikeService;
use App\Services\PremiumHelper;

/**
 * The personal sizing report (what Premium sells). A report is a saved snapshot of the rider's
 * measurements and, for the bike they ride today (My bikes), a part-by-part verdict: frame size,
 * saddle height and setback, stem, bar width and reach, crank length, with what to keep, adjust or
 * replace and why (BikeSetupAudit). A short appendix lists the best-fitting bikes if they ever
 * replace the frame. Reports saved before version 2 hold the old catalogue list and still display.
 */
class ReportApiController extends ApiController
{
    private const DISCIPLINES = ['road' => 'Road', 'gravel' => 'Gravel', 'mtb' => 'Mountain'];

    /** POST /api/reports  uses one single-report credit unless the 6-month pass is active */
    public function create($vars = []): void
    {
        $user = $this->requireAuthUser();
        $measurement = (new BodyMeasurementService())->getByUserId((int) $user->id);
        if ($measurement === null) {
            $this->jsonError('Save your body measurements first.', 404);
        }
        $rider = FitAnalysisService::rider($measurement);
        // The report is about the rider's own bike: check that one exists before a credit is used.
        $audits = $this->ownBikes((int) $user->id, $rider);
        if ($audits === []) {
            $this->jsonError('Add your current bike under My bikes first: pick the model and size, or type its stack and reach.', 422);
        }

        $premium = new PremiumRepository();
        $usedCredit = false;
        if (!PremiumHelper::isPremium($user)) {
            if (!$premium->useReportCredit((int) $user->id)) {
                $this->jsonError('Buy a sizing report or the 6-month pass first.', 402);
            }
            $usedCredit = true;
        }

        try {
            $id = (new FitReportRepository())->create(
                (int) $user->id,
                self::measurementSnapshot($measurement),
                [
                    'version' => 2,
                    'bikes' => $audits,
                    'tips' => FitAnalysisService::riderTips($rider),
                    'alternatives' => $this->alternatives($rider, $audits[0]['discipline']),
                ]
            );
        } catch (\Throwable $e) {
            if ($usedCredit) {
                $premium->returnReportCredit((int) $user->id);
            }
            throw $e;
        }
        $this->jsonResponse((new FitReportRepository())->findForUser($id, (int) $user->id), 201);
    }

    /** Example rider for the public sample report. */
    private const SAMPLE_RIDER = [
        'height_cm' => 178, 'inseam_cm' => 83, 'shoulder_width_cm' => 39,
        'weight_kg' => null, 'riding_style' => 'sport', 'flexibility' => 'medium', 'experience' => 'some', 'pain' => ['back'],
    ];

    /** The sample rider's current bike: a size 56 endurance bike, set up the way it came from the shop. */
    private const SAMPLE_BIKE = ['brand' => 'Trek', 'model' => 'Domane SL Gen 3-4', 'frame_size' => '56'];
    private const SAMPLE_SETUP = [
        'stem_mm' => 110, 'stem_angle_deg' => -6, 'spacers_mm' => 25, 'bar_width_mm' => 420, 'bar_reach_mm' => 80,
        'crank_mm' => 175, 'saddle_height_mm' => 735, 'saddle_setback_mm' => 55, 'cockpit' => 'separate',
    ];

    /**
     * GET /api/reports/sample  (no login) A real report, worked out live, for an example rider and the bike
     * they ride today. Shown on the Premium page so buyers see what they get.
     */
    public function sample($vars = []): void
    {
        $rider = FitAnalysisService::rider(self::SAMPLE_RIDER);
        $sizes = $this->sizesOf(self::SAMPLE_BIKE['brand'], self::SAMPLE_BIKE['model']);
        $bike = null;
        foreach ($sizes as $b) {
            if ((string) $b->frame_size === self::SAMPLE_BIKE['frame_size']) {
                $bike = $b;
            }
        }
        $bikes = [];
        if ($bike !== null) {
            $audit = (new BikeSetupAudit())->audit($bike, self::SAMPLE_SETUP, $rider, $sizes);
            if ($audit !== null) {
                $bikes[] = $this->withBike($audit, 0, sprintf('%s %s, size %s', $bike->brand, $bike->model, $bike->frame_size),
                    $bike, self::SAMPLE_SETUP);
            }
        }

        header('Cache-Control: public, max-age=3600');
        $this->jsonResponse([
            'id' => 'sample',
            'sample' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'measurements' => [
                'height_cm' => 178, 'inseam_cm' => 83, 'shoulder_width_cm' => 39,
                'riding_style' => 'sport', 'flexibility' => 'medium', 'experience' => 'some', 'pain' => ['back'],
            ],
            'results' => [
                'version' => 2,
                'bikes' => $bikes,
                'tips' => FitAnalysisService::riderTips($rider),
                'alternatives' => $this->alternatives($rider, 'road'),
            ],
        ]);
    }

    /** GET /api/reports */
    public function index($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->jsonResponse(['data' => (new FitReportRepository())->listForUser((int) $user->id)]);
    }

    /** GET /api/reports/{id} */
    public function show($vars = []): void
    {
        $user = $this->requireAuthUser();
        $report = (new FitReportRepository())->findForUser((int) ($vars['id'] ?? 0), (int) $user->id);
        if ($report === null) {
            $this->jsonError('Report not found', 404);
        }
        $this->jsonResponse($report);
    }

    /** @return array<string, mixed> */
    private static function measurementSnapshot(BodyMeasurementModel $m): array
    {
        $rider = FitAnalysisService::rider($m);
        return [
            'height_cm' => $rider['height_cm'],
            'inseam_cm' => $rider['inseam_cm'],
            'shoulder_width_cm' => $m->shoulder_width_cm !== null ? (float) $m->shoulder_width_cm : null,
            'sternum_height_cm' => $rider['sternum_height_cm'],
            'arm_length_cm' => $rider['arm_length_cm'],
            'thigh_length_cm' => $rider['thigh_length_cm'],
            'toe_touch' => $rider['toe_touch'],
            'plank' => $rider['plank'],
            'riding_style' => $rider['riding_style'],
            'flexibility' => $rider['flexibility'],
            'experience' => $rider['experience'],
            'pain' => $rider['pain'],
        ];
    }

    /**
     * If the rider ever replaces the frame: the three best-fitting catalogue bikes of the same discipline,
     * each in its best size. A short appendix, not the main report.
     *
     * @return list<array<string, mixed>>
     */
    private function alternatives(array $rider, string $discipline): array
    {
        $bikes = array_values(array_filter(
            (new BikeService())->getAll(),
            static fn ($b) => FitAnalysisService::discipline($b->category ?? 'road') === $discipline
        ));
        $out = [];
        foreach ((new FitAnalysisService())->rankModels($bikes, $rider, 1) as $row) {
            $b = $row['bike'];
            $out[] = [
                'bike_id' => (int) $b->id,
                'brand' => $b->brand,
                'model' => $b->model,
                'frame_size' => $b->frame_size,
                'verdict' => $row['fit']['verdict'],
                'setup' => RankingApiController::setup($row['fit']),
            ];
            if (count($out) === 3) {
                break;
            }
        }
        return $out;
    }

    /** @return BikeModel[] every size of one catalogue model */
    private function sizesOf(string $brand, string $model): array
    {
        return array_values(array_filter(
            (new BikeService())->getAll(),
            static fn ($b) => $b->brand === $brand && $b->model === $model
        ));
    }

    /**
     * The rider's own bikes with known geometry (from the catalogue bike they picked, or typed in),
     * each checked part by part against their target position.
     *
     * @return list<array<string, mixed>>
     */
    private function ownBikes(int $userId, array $rider): array
    {
        $bikes = new BikeService();
        $audit = new BikeSetupAudit();
        $out = [];
        $myBikes = new MyBikeService();
        foreach ($myBikes->getByUserId($userId) as $mine) {
            $catalogue = $mine->bike_id ? $bikes->findById((int) $mine->bike_id) : null;
            $b = new BikeModel();
            $b->id = 0;
            $b->brand = $catalogue->brand ?? '';
            $b->model = $catalogue->model ?? '';
            $b->category = $catalogue->category ?? 'road';
            $b->frame_size = $catalogue->frame_size ?? '';
            $b->stack_mm = $mine->stack_mm ?: ($catalogue->stack_mm ?? null);
            $b->reach_mm = $mine->reach_mm ?: ($catalogue->reach_mm ?? null);
            $b->head_tube_angle = $mine->head_tube_angle ?: ($catalogue->head_tube_angle ?? null);
            $b->seat_tube_angle = $mine->seat_tube_angle ?: ($catalogue->seat_tube_angle ?? null);
            // The parts on the bike today: the stock build with the rider's changes on top.
            $parts = $myBikes->partsOf($mine);
            $setup = BikeParts::auditSetup($parts['effective']);
            if ($catalogue === null && $parts['build'] !== null) {
                $b->brand = $parts['build']['brand'];
                $b->model = $parts['build']['model'];
                $b->category = $parts['build']['category'];
                $b->frame_size = $parts['build']['frame_size'];
            }
            $sizes = $catalogue ? $this->sizesOf($catalogue->brand, $catalogue->model) : [];
            $result = $audit->audit($b, $setup, $rider, $sizes);
            if ($result === null) {
                continue;
            }
            $label = trim($b->brand . ' ' . $b->model . ($b->frame_size !== '' ? ', size ' . $b->frame_size : ''));
            $name = trim((string) ($mine->nickname ?? '')) ?: ($label !== '' ? $label : 'My bike');
            $out[] = $this->withBike($result, (int) $mine->id, $name, $catalogue, $setup)
                + ['setup_estimated' => BikeParts::estimatedSetupKeys($parts['parts'])];
        }
        return $out;
    }

    /** Adds the bike's name and the numbers the rider typed in, so the report shows what it was based on. */
    private function withBike(array $audit, int $myBikeId, string $name, ?BikeModel $catalogue, array $setup): array
    {
        return [
            'my_bike_id' => $myBikeId,
            'name' => $name,
            'catalogue_bike_id' => $catalogue ? (int) $catalogue->id : null,
            'model' => $catalogue ? trim($catalogue->brand . ' ' . $catalogue->model) : null,
            'frame_size' => $catalogue->frame_size ?? null,
            'setup_given' => $setup,
        ] + $audit;
    }
}

<?php

namespace App\Controllers\Api;

use App\Models\BikeModel;
use App\Models\BodyMeasurementModel;
use App\Repositories\FitReportRepository;
use App\Repositories\PremiumRepository;
use App\Services\BikeService;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\MyBikeService;
use App\Services\PremiumHelper;

/**
 * The personal sizing report (what Premium sells). A report is a saved snapshot: the rider's
 * measurements, advice from their answers, for every bike model the best sizes with the full setup,
 * and how the bikes they already own (My bikes) compare with their target position.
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

        $premium = new PremiumRepository();
        $usedCredit = false;
        if (!PremiumHelper::isPremium($user)) {
            if (!$premium->useReportCredit((int) $user->id)) {
                $this->jsonError('Buy a sizing report or the 6-month pass first.', 402);
            }
            $usedCredit = true;
        }

        try {
            $rider = FitAnalysisService::rider($measurement);
            $id = (new FitReportRepository())->create(
                (int) $user->id,
                self::measurementSnapshot($measurement),
                [
                    'blocks' => $this->results($rider),
                    'tips' => FitAnalysisService::riderTips($rider),
                    'own_bikes' => $this->ownBikes((int) $user->id, $rider),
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
        'height_cm' => 178, 'inseam_cm' => 83, 'arm_span_cm' => 180, 'shoulder_width_cm' => 42,
        'weight_kg' => null, 'riding_style' => 'sport', 'flexibility' => 'medium', 'experience' => 'some', 'pain' => ['back'],
    ];

    /**
     * GET /api/reports/sample  (no login) A real report, worked out live from the current catalogue,
     * for an example rider, with an example own bike. Shown on the Premium page so buyers see what they get.
     * Only the road block is complete; the others show their first two bikes.
     */
    public function sample($vars = []): void
    {
        $rider = FitAnalysisService::rider(self::SAMPLE_RIDER);
        $blocks = $this->results($rider);
        foreach ($blocks as $i => $block) {
            if ($block['discipline'] !== 'road') {
                $blocks[$i]['bikes'] = array_slice($block['bikes'], 0, 2);
            }
        }

        // Their current bike: a 56 cm endurance frame with a 110 mm stem and 44 cm bars.
        $own = [];
        $b = new BikeModel();
        $b->id = 0;
        $b->category = 'endurance';
        $b->stack_mm = 590;
        $b->reach_mm = 383;
        $b->head_tube_angle = 72.5;
        $b->seat_tube_angle = 73.5;
        $f = (new FitAnalysisService())->evaluate($b, $rider);
        $changes = [];
        if (abs(110 - $f['stem_mm']) >= 10) {
            $changes[] = sprintf('Swap your 110 mm stem for a %d mm one.', $f['stem_mm']);
        }
        if (abs(440 - $f['bar_width_mm']) >= 20) {
            $changes[] = sprintf('Your bars are 440 mm wide; %d mm suits your shoulders better.', $f['bar_width_mm']);
        }
        $own[] = [
            'my_bike_id' => 0,
            'name' => 'Example: my current endurance bike (56)',
            'verdict' => $f['verdict'],
            'fit_score' => $f['score'],
            'reasons' => $f['reasons'],
            'setup' => RankingApiController::setup($f),
            'changes' => $changes,
        ];

        header('Cache-Control: public, max-age=3600');
        $this->jsonResponse([
            'id' => 'sample',
            'sample' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'measurements' => [
                'height_cm' => 178, 'inseam_cm' => 83, 'arm_span_cm' => 180, 'shoulder_width_cm' => 42,
                'riding_style' => 'sport', 'flexibility' => 'medium', 'experience' => 'some', 'pain' => ['back'],
            ],
            'results' => [
                'blocks' => $blocks,
                'tips' => FitAnalysisService::riderTips($rider),
                'own_bikes' => $own,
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
            'arm_span_cm' => $m->arm_span_cm !== null ? (float) $m->arm_span_cm : null,
            'shoulder_width_cm' => $m->shoulder_width_cm !== null ? (float) $m->shoulder_width_cm : null,
            'riding_style' => $rider['riding_style'],
            'flexibility' => $rider['flexibility'],
            'experience' => $rider['experience'],
            'pain' => $rider['pain'],
        ];
    }

    /** @return array<int, array<string, mixed>> one block per discipline */
    private function results(array $rider): array
    {
        $fit = new FitAnalysisService();
        $all = (new BikeService())->getAll();
        $out = [];
        foreach (self::DISCIPLINES as $discipline => $label) {
            $bikes = array_values(array_filter(
                $all,
                static fn ($b) => FitAnalysisService::discipline($b->category ?? 'road') === $discipline
            ));
            $rows = [];
            foreach ($fit->rankModels($bikes, $rider) as $row) {
                $b = $row['bike'];
                $f = $row['fit'];
                $rows[] = [
                    'bike_id' => (int) $b->id,
                    'brand' => $b->brand,
                    'model' => $b->model,
                    'year' => $b->year,
                    'frame_size' => $b->frame_size,
                    'verdict' => $f['verdict'],
                    'fit_score' => $f['score'],
                    'reasons' => $f['reasons'],
                    'setup' => RankingApiController::setup($f),
                ];
            }
            $out[] = [
                'discipline' => $discipline,
                'label' => $label,
                'saddle_height_mm' => $rows[0]['setup']['saddle_height_mm'] ?? null,
                'saddle_setback_mm' => $rows[0]['setup']['saddle_setback_mm'] ?? null,
                'crank_length_mm' => FitAnalysisService::crankLength($rider, $discipline),
                'bikes' => $rows,
            ];
        }
        return $out;
    }

    /**
     * The rider's own bikes with known geometry (typed in, or from the catalogue bike they picked):
     * what to change on each to reach the target position.
     *
     * @return list<array<string, mixed>>
     */
    private function ownBikes(int $userId, array $rider): array
    {
        $fit = new FitAnalysisService();
        $bikes = new BikeService();
        $out = [];
        foreach ((new MyBikeService())->getByUserId($userId) as $mine) {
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
            if (!$b->stack_mm || !$b->reach_mm) {
                continue;
            }
            $f = $fit->evaluate($b, $rider);
            $name = trim((string) ($mine->nickname ?? '')) ?: trim($b->brand . ' ' . $b->model . ' ' . $b->frame_size);
            $changes = [];
            if ($mine->stem_length_mm && abs($mine->stem_length_mm - $f['stem_mm']) >= 10) {
                $changes[] = sprintf('Swap your %d mm stem for a %d mm one.', $mine->stem_length_mm, $f['stem_mm']);
            }
            if ($mine->handlebar_width_mm && abs($mine->handlebar_width_mm - $f['bar_width_mm']) >= 20) {
                $changes[] = sprintf('Your bars are %d mm wide; %d mm suits your shoulders better.', $mine->handlebar_width_mm, $f['bar_width_mm']);
            }
            if ($mine->crank_length_mm && abs((float) $mine->crank_length_mm - $f['crank_length_mm']) >= 5) {
                $changes[] = sprintf('Your cranks are %s mm; %s mm would suit your leg length, next time you replace them.',
                    rtrim(rtrim(number_format((float) $mine->crank_length_mm, 1), '0'), '.'), rtrim(rtrim(number_format($f['crank_length_mm'], 1), '0'), '.'));
            }
            $out[] = [
                'my_bike_id' => (int) $mine->id,
                'name' => $name !== '' ? $name : 'My bike',
                'verdict' => $f['verdict'],
                'fit_score' => $f['score'],
                'reasons' => $f['reasons'],
                'setup' => RankingApiController::setup($f),
                'changes' => $changes,
            ];
        }
        return $out;
    }
}

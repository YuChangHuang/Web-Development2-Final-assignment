<?php

namespace App\Controllers\Api;

use App\Models\BodyMeasurementModel;
use App\Repositories\FitReportRepository;
use App\Repositories\PremiumRepository;
use App\Services\BikeService;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\PremiumHelper;

/**
 * The personal sizing report (what Premium sells). A report is a saved snapshot: the rider's
 * measurements and, for every bike model, the best sizes with the full setup.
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
            $id = (new FitReportRepository())->create(
                (int) $user->id,
                self::measurementSnapshot($measurement),
                $this->results(FitAnalysisService::rider($measurement))
            );
        } catch (\Throwable $e) {
            if ($usedCredit) {
                $premium->returnReportCredit((int) $user->id);
            }
            throw $e;
        }
        $this->jsonResponse((new FitReportRepository())->findForUser($id, (int) $user->id), 201);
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
                'bikes' => $rows,
            ];
        }
        return $out;
    }
}

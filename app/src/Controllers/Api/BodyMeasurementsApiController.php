<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Models\BodyMeasurementModel;
use App\Repositories\BodyMeasurementRepository;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\MeasurementValidator;

class BodyMeasurementsApiController extends ApiController
{
    private BodyMeasurementService $service;
    private BodyMeasurementRepository $repo;

    public function __construct()
    {
        parent::__construct();
        $this->service = new BodyMeasurementService();
        $this->repo = new BodyMeasurementRepository();
    }

    public function me($vars = []): void
    {
        $user = $this->requireAuthUser();
        $m = $this->service->getByUserId((int) $user->id);
        if ($m === null) {
            $this->jsonError('No body measurements on file', 404);
        }
        $this->jsonResponse($this->serialize($m));
    }

    public function store($vars = []): void
    {
        $user = $this->requireAuthUser();
        $uid = (int) $user->id;
        if ($this->service->getByUserId($uid) !== null) {
            $this->jsonError('Measurements already exist. Use PUT to update.', 409);
        }
        $m = new BodyMeasurementModel();
        $m->user_id = $uid;
        $this->applyBody($m, JsonInput::parseBody());

        $id = $this->repo->create($m);
        $created = $this->repo->findById($id);
        if ($created === null) {
            $this->jsonError('Create failed', 500);
        }
        $this->jsonResponse($this->serialize($created), 201);
    }

    public function updateMe($vars = []): void
    {
        $user = $this->requireAuthUser();
        $existing = $this->service->getByUserId((int) $user->id);
        if ($existing === null) {
            $this->jsonError('No body measurements to update', 404);
        }
        $this->applyBody($existing, JsonInput::parseBody());
        $this->repo->update($existing);
        $this->jsonResponse($this->serialize($this->repo->findById((int) $existing->id)));
    }

    public function updateById($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $existing = $this->repo->findById($id);
        if ($existing === null || (int) $existing->user_id !== (int) $user->id) {
            $this->jsonError('Not found', 404);
        }
        $this->applyBody($existing, JsonInput::parseBody());
        $this->repo->update($existing);
        $this->jsonResponse($this->serialize($this->repo->findById($id)));
    }

    public function deleteMe($vars = []): void
    {
        $user = $this->requireAuthUser();
        $existing = $this->service->getByUserId((int) $user->id);
        if ($existing === null) {
            $this->jsonError('Not found', 404);
        }
        $this->repo->delete((int) $existing->id);
        $this->jsonResponse(['message' => 'Deleted']);
    }

    public function destroy($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $existing = $this->repo->findById($id);
        if ($existing === null || (int) $existing->user_id !== (int) $user->id) {
            $this->jsonError('Not found', 404);
        }
        $this->repo->delete($id);
        $this->jsonResponse(['message' => 'Deleted']);
    }

    /**
     * Merges the request into the model (fields left out keep their value), then validates the
     * result. Sends 422 with per-field errors when something cannot be right.
     *
     * @param array<string, mixed> $body
     */
    private function applyBody(BodyMeasurementModel $m, array $body): void
    {
        foreach (array_keys(MeasurementValidator::RANGES) as $k) {
            if (!array_key_exists($k, $body)) {
                continue;
            }
            $v = $body[$k];
            if ($v === null || $v === '') {
                $m->$k = null;
            } elseif (is_numeric($v)) {
                $m->$k = (float) $v;
            } else {
                $this->jsonError('Please check your measurements.', 422, ['errors' => [$k => 'Must be a number.']]);
            }
        }
        if (in_array($body['riding_style'] ?? null, FitAnalysisService::STYLES, true)) {
            $m->riding_style = $body['riding_style'];
        }
        if (in_array($body['flexibility'] ?? null, FitAnalysisService::FLEXIBILITY, true)) {
            $m->flexibility = $body['flexibility'];
        }
        if (in_array($body['experience'] ?? null, FitAnalysisService::EXPERIENCE, true)) {
            $m->experience = $body['experience'];
        }
        foreach (['toe_touch' => FitAnalysisService::TOE_TOUCH, 'plank' => FitAnalysisService::PLANK] as $k => $allowed) {
            if (array_key_exists($k, $body)) {
                $m->$k = in_array($body[$k], array_keys($allowed), true) ? $body[$k] : null;
            }
        }
        // The toe-touch test replaces the old self-rating, so the stored flexibility follows it.
        if ($m->toe_touch !== null) {
            $m->flexibility = FitAnalysisService::TOE_TOUCH[$m->toe_touch];
        }
        if (array_key_exists('pain', $body)) {
            $pain = FitAnalysisService::painList($body['pain'] ?? '');
            $m->pain = $pain === [] ? null : implode(',', $pain);
        }

        $check = MeasurementValidator::check(self::values($m));
        if ($check['errors'] !== []) {
            $this->jsonError('Please check your measurements.', 422, ['errors' => $check['errors']]);
        }

        // Body measurements (weight above all) can count as health data, so we only store them
        // with the user's explicit agreement. Withdrawing it = deleting the measurements.
        if (($body['consent'] ?? false) === true && $m->consent_at === null) {
            $m->consent_at = gmdate('Y-m-d H:i:s');
        }
        if ($m->consent_at === null) {
            $this->jsonError('Please agree to us storing your measurements.', 422, [
                'errors' => ['consent' => 'Tick the box to let us store your measurements in your account.'],
            ]);
        }
    }

    /** @return array<string, float|null> */
    private static function values(BodyMeasurementModel $m): array
    {
        $out = [];
        foreach (array_keys(MeasurementValidator::RANGES) as $k) {
            $out[$k] = isset($m->$k) ? (float) $m->$k : null;
        }
        return $out;
    }

    private function serialize(BodyMeasurementModel $m): array
    {
        return [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'height_cm' => (float) $m->height_cm,
            'inseam_cm' => (float) $m->inseam_cm,
            'arm_span_cm' => $m->arm_span_cm !== null ? (float) $m->arm_span_cm : null,
            'shoulder_width_cm' => $m->shoulder_width_cm !== null ? (float) $m->shoulder_width_cm : null,
            'weight_kg' => $m->weight_kg !== null ? (float) $m->weight_kg : null,
            'sternum_height_cm' => $m->sternum_height_cm !== null ? (float) $m->sternum_height_cm : null,
            'arm_length_cm' => $m->arm_length_cm !== null ? (float) $m->arm_length_cm : null,
            'thigh_length_cm' => $m->thigh_length_cm !== null ? (float) $m->thigh_length_cm : null,
            'toe_touch' => $m->toe_touch,
            'plank' => $m->plank,
            'riding_style' => $m->riding_style,
            'flexibility' => $m->flexibility,
            'experience' => $m->experience,
            'pain' => FitAnalysisService::painList($m->pain ?? ''),
            'consent_at' => $m->consent_at,
            'warnings' => MeasurementValidator::check(self::values($m))['warnings'],
            'created_at' => $m->created_at,
            'updated_at' => $m->updated_at,
        ];
    }
}

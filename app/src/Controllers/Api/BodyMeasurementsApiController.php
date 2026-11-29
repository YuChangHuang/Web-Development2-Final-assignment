<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Models\BodyMeasurementModel;
use App\Repositories\BodyMeasurementRepository;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;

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
        $body = JsonInput::parseBody();
        $parsed = $this->parseCreate($body);
        if ($parsed === null) {
            $this->jsonError('height_cm, inseam_cm, arm_span_cm, shoulder_width_cm are required', 400);
        }

        $m = new BodyMeasurementModel();
        $m->user_id = $uid;
        $m->height_cm = $parsed['height_cm'];
        $m->inseam_cm = $parsed['inseam_cm'];
        $m->arm_span_cm = $parsed['arm_span_cm'];
        $m->shoulder_width_cm = $parsed['shoulder_width_cm'];
        $m->weight_kg = $parsed['weight_kg'];
        $m->riding_style = $parsed['riding_style'] ?? 'sport';
        $m->flexibility = $parsed['flexibility'] ?? 'medium';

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
        $body = JsonInput::parseBody();
        $parsed = $this->parsePatch($body);
        if ($parsed === null) {
            $this->jsonError('Provide at least one field to update', 400);
        }
        $this->applyPatch($existing, $parsed);
        $this->repo->update($existing);
        $fresh = $this->repo->findById((int) $existing->id);
        $this->jsonResponse($this->serialize($fresh));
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
        $body = JsonInput::parseBody();
        $parsed = $this->parsePatch($body);
        if ($parsed === null) {
            $this->jsonError('Provide at least one field to update', 400);
        }
        $this->applyPatch($existing, $parsed);
        $this->repo->update($existing);
        $fresh = $this->repo->findById($id);
        $this->jsonResponse($this->serialize($fresh));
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
     * @param array<string, mixed> $body
     * @return array<string, float|string|null>|null
     */
    private function parseCreate(array $body): ?array
    {
        foreach (['height_cm', 'inseam_cm', 'arm_span_cm', 'shoulder_width_cm'] as $k) {
            if (!isset($body[$k]) || $body[$k] === '') {
                return null;
            }
        }
        return [
            'height_cm' => (float) $body['height_cm'],
            'inseam_cm' => (float) $body['inseam_cm'],
            'arm_span_cm' => (float) $body['arm_span_cm'],
            'shoulder_width_cm' => (float) $body['shoulder_width_cm'],
            'weight_kg' => isset($body['weight_kg']) && $body['weight_kg'] !== '' ? (float) $body['weight_kg'] : null,
        ] + self::parseChoices($body);
    }

    /**
     * Riding style and flexibility; unknown values are ignored so the defaults apply.
     *
     * @param array<string, mixed> $body
     * @return array<string, string>
     */
    private static function parseChoices(array $body): array
    {
        $out = [];
        if (in_array($body['riding_style'] ?? null, FitAnalysisService::STYLES, true)) {
            $out['riding_style'] = $body['riding_style'];
        }
        if (in_array($body['flexibility'] ?? null, FitAnalysisService::FLEXIBILITY, true)) {
            $out['flexibility'] = $body['flexibility'];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, float|string|null>|null
     */
    private function parsePatch(array $body): ?array
    {
        $out = [];
        foreach (['height_cm', 'inseam_cm', 'arm_span_cm', 'shoulder_width_cm'] as $k) {
            if (array_key_exists($k, $body) && $body[$k] !== '') {
                $out[$k] = (float) $body[$k];
            }
        }
        if (array_key_exists('weight_kg', $body)) {
            $out['weight_kg'] = $body['weight_kg'] === null || $body['weight_kg'] === '' ? null : (float) $body['weight_kg'];
        }
        $out += self::parseChoices($body);
        return $out === [] ? null : $out;
    }

    /**
     * @param array<string, float|string|null> $parsed
     */
    private function applyPatch(BodyMeasurementModel $m, array $parsed): void
    {
        foreach (['height_cm', 'inseam_cm', 'arm_span_cm', 'shoulder_width_cm'] as $k) {
            if (array_key_exists($k, $parsed)) {
                $m->$k = (float) $parsed[$k];
            }
        }
        if (array_key_exists('weight_kg', $parsed)) {
            $m->weight_kg = $parsed['weight_kg'];
        }
        foreach (['riding_style', 'flexibility'] as $k) {
            if (isset($parsed[$k])) {
                $m->$k = (string) $parsed[$k];
            }
        }
    }

    private function serialize(BodyMeasurementModel $m): array
    {
        return [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'height_cm' => (float) $m->height_cm,
            'inseam_cm' => (float) $m->inseam_cm,
            'arm_span_cm' => (float) $m->arm_span_cm,
            'shoulder_width_cm' => (float) $m->shoulder_width_cm,
            'weight_kg' => $m->weight_kg !== null ? (float) $m->weight_kg : null,
            'riding_style' => $m->riding_style,
            'flexibility' => $m->flexibility,
            'created_at' => $m->created_at,
            'updated_at' => $m->updated_at,
        ];
    }
}

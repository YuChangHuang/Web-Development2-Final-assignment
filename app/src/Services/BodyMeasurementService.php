<?php

namespace App\Services;

use App\Repositories\IBodyMeasurementRepository;
use App\Repositories\BodyMeasurementRepository;
use App\Models\BodyMeasurementModel;

class BodyMeasurementService implements IBodyMeasurementService
{
    private IBodyMeasurementRepository $bodyMeasurementRepository;

    public function __construct()
    {
        $this->bodyMeasurementRepository = new BodyMeasurementRepository();
    }

    public function getByUserId(int $userId): ?BodyMeasurementModel
    {
        return $this->bodyMeasurementRepository->findByUserId($userId);
    }

    public function createOrUpdate(int $userId, float $heightCm, float $inseamCm, float $armSpanCm, float $shoulderWidthCm, ?float $weightKg = null): BodyMeasurementModel
    {
        $existing = $this->bodyMeasurementRepository->findByUserId($userId);
        
        if ($existing) {
            $existing->height_cm = $heightCm;
            $existing->inseam_cm = $inseamCm;
            $existing->arm_span_cm = $armSpanCm;
            $existing->shoulder_width_cm = $shoulderWidthCm;
            $existing->weight_kg = $weightKg;
            $this->bodyMeasurementRepository->update($existing);
            return $existing;
        } else {
            $measurement = new BodyMeasurementModel();
            $measurement->user_id = $userId;
            $measurement->height_cm = $heightCm;
            $measurement->inseam_cm = $inseamCm;
            $measurement->arm_span_cm = $armSpanCm;
            $measurement->shoulder_width_cm = $shoulderWidthCm;
            $measurement->weight_kg = $weightKg;
            $this->bodyMeasurementRepository->create($measurement);
            return $this->bodyMeasurementRepository->findByUserId($userId) ?? $measurement;
        }
    }

    public function delete(int $id): void
    {
        $this->bodyMeasurementRepository->delete($id);
    }
}

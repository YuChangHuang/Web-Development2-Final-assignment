<?php

namespace App\Services;

use App\Models\BodyMeasurementModel;

interface IBodyMeasurementService
{
    public function getByUserId(int $userId): ?BodyMeasurementModel;
    public function createOrUpdate(int $userId, float $heightCm, float $inseamCm, float $armSpanCm, float $shoulderWidthCm, ?float $weightKg = null): BodyMeasurementModel;
    public function delete(int $id): void;
}

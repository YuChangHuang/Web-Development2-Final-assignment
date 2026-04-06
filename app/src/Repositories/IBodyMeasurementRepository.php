<?php

namespace App\Repositories;

use App\Models\BodyMeasurementModel;

interface IBodyMeasurementRepository
{
    public function findByUserId(int $userId): ?BodyMeasurementModel;

    public function findById(int $id): ?BodyMeasurementModel;
    public function create(BodyMeasurementModel $measurement): int;
    public function update(BodyMeasurementModel $measurement): void;
    public function delete(int $id): void;
}

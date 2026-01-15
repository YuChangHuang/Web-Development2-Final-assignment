<?php

namespace App\Services;

use App\Models\BikeModel;

interface IBikeService
{
    public function getAll(): array;
    public function findById(int $id): ?BikeModel;
}

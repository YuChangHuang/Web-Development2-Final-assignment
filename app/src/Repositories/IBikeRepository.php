<?php

namespace App\Repositories;

use App\Models\BikeModel;

interface IBikeRepository
{
    public function getAll(): array;
    public function findById(int $id): ?BikeModel;
}

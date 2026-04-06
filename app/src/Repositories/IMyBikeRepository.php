<?php

namespace App\Repositories;

use App\Models\MyBikeModel;

interface IMyBikeRepository
{
    public function findByUserId(int $userId): array;
    public function findById(int $id): ?MyBikeModel;
    public function create(MyBikeModel $myBike): int;

    public function countByUserId(int $userId): int;
    public function update(MyBikeModel $myBike): void;
    public function delete(int $id): void;
}

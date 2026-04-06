<?php

namespace App\Services;

use App\Models\MyBikeModel;

interface IMyBikeService
{
    public function getByUserId(int $userId): array;

    public function countByUserId(int $userId): int;
    public function findById(int $id): ?MyBikeModel;
    public function create(int $userId, ?int $bikeId, ?string $nickname, ?string $notes, ?string $imageUrl = null): MyBikeModel;
    public function createFromModel(MyBikeModel $m): MyBikeModel;
    public function save(MyBikeModel $m): void;
    public function update(int $id, ?int $bikeId, ?string $nickname, ?string $notes, ?string $imageUrl = null): void;
    public function delete(int $id): void;
}

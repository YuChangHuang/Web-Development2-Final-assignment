<?php

namespace App\Repositories;

use App\Models\BikeModel;

interface IBikeRepository
{
    public function getAll(): array;

    /**
     * @param array{search?:string, brand?:string, model?:string, category?:string, sort?:string, order?:string, page?:int, per_page?:int, unique_model?:bool} $filters
     * @return array{bikes: BikeModel[], total: int}
     */
    public function findFiltered(array $filters): array;

    public function findFacets(array $filters): array;

    public function findById(int $id): ?BikeModel;

    /**
     * Same model line (brand + model), all frame sizes. Ordered by id (insert order).
     *
     * @return list<array{id: int, frame_size: string|null}>
     */
    public function findFrameSizeOptionsByBrandModel(string $brand, string $model): array;

    /**
     * All rows for this model line (same brand + model), ordered by id.
     *
     * @return list<BikeModel>
     */
    public function findAllByBrandAndModel(string $brand, string $model): array;

    public function create(BikeModel $bike): int;

    public function update(BikeModel $bike): void;

    public function delete(int $id): bool;
}

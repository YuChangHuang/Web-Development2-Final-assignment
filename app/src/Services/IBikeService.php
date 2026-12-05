<?php

namespace App\Services;

use App\Models\BikeModel;

interface IBikeService
{
    public function getAll(): array;

    /**
     * @param array{search?:string, brand?:string, model?:string, category?:string, year?:int|string, sort?:string, order?:string, page?:int, per_page?:int, unique_model?:bool} $filters
     * @return array{bikes: BikeModel[], total: int, page: int, per_page: int}
     */
    public function listFiltered(array $filters): array;

    /**
     * Filter options (brands, categories, model years) with how many models each would show.
     *
     * @param array{search?:string, brand?:string, category?:string, year?:int|string} $filters
     */
    public function facets(array $filters): array;

    public function findById(int $id): ?BikeModel;

    /**
     * @return list<array{id: int, frame_size: string|null}>
     */
    public function findFrameSizeOptionsByBrandModel(string $brand, string $model): array;

    /**
     * @return list<BikeModel>
     */
    public function findAllByBrandAndModel(string $brand, string $model): array;

    public function create(BikeModel $bike): BikeModel;

    public function update(BikeModel $bike): ?BikeModel;

    public function delete(int $id): bool;
}

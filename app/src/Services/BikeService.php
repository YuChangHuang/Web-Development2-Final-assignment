<?php

namespace App\Services;

use App\Models\BikeModel;
use App\Repositories\IBikeRepository;
use App\Repositories\BikeRepository;

class BikeService implements IBikeService
{
    private IBikeRepository $bikeRepository;

    public function __construct()
    {
        $this->bikeRepository = new BikeRepository();
    }

    public function getAll(): array
    {
        return $this->bikeRepository->getAll();
    }

    public function listFiltered(array $filters): array
    {
        return $this->bikeRepository->findFiltered($filters);
    }

    public function facets(array $filters): array
    {
        return $this->bikeRepository->findFacets($filters);
    }

    public function findById(int $id): ?BikeModel
    {
        return $this->bikeRepository->findById($id);
    }

    public function findFrameSizeOptionsByBrandModel(string $brand, string $model): array
    {
        return $this->bikeRepository->findFrameSizeOptionsByBrandModel($brand, $model);
    }

    public function findAllByBrandAndModel(string $brand, string $model): array
    {
        return $this->bikeRepository->findAllByBrandAndModel($brand, $model);
    }

    public function create(BikeModel $bike): BikeModel
    {
        $id = $this->bikeRepository->create($bike);
        return $this->bikeRepository->findById($id);
    }

    public function update(BikeModel $bike): ?BikeModel
    {
        if (!$bike->id) {
            return null;
        }
        $existing = $this->bikeRepository->findById((int) $bike->id);
        if (!$existing) {
            return null;
        }
        $this->bikeRepository->update($bike);
        return $this->bikeRepository->findById((int) $bike->id);
    }

    public function delete(int $id): bool
    {
        return $this->bikeRepository->delete($id);
    }
}

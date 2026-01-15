<?php

namespace App\Services;

use App\Repositories\IBikeRepository;
use App\Repositories\BikeRepository;
use App\Models\BikeModel;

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

    public function findById(int $id): ?BikeModel
    {
        return $this->bikeRepository->findById($id);
    }
}

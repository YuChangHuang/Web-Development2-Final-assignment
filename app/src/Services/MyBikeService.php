<?php

namespace App\Services;

use App\Repositories\IMyBikeRepository;
use App\Repositories\MyBikeRepository;
use App\Models\MyBikeModel;

class MyBikeService implements IMyBikeService
{
    private IMyBikeRepository $myBikeRepository;

    public function __construct()
    {
        $this->myBikeRepository = new MyBikeRepository();
    }

    public function getByUserId(int $userId): array
    {
        return $this->myBikeRepository->findByUserId($userId);
    }

    public function findById(int $id): ?MyBikeModel
    {
        return $this->myBikeRepository->findById($id);
    }

    public function create(int $userId, ?int $bikeId, ?string $nickname, ?string $notes, ?string $imageUrl = null): MyBikeModel
    {
        $myBike = new MyBikeModel();
        $myBike->user_id = $userId;
        $myBike->bike_id = $bikeId;
        $myBike->nickname = $nickname;
        $myBike->notes = $notes;
        $myBike->image_url = $imageUrl;
        $this->myBikeRepository->create($myBike);
        
        // Get the created bike with ID
        $created = $this->myBikeRepository->findByUserId($userId);
        return end($created);
    }

    public function update(int $id, ?int $bikeId, ?string $nickname, ?string $notes, ?string $imageUrl = null): void
    {
        $myBike = $this->myBikeRepository->findById($id);
        if (!$myBike) {
            return;
        }
        
        $myBike->bike_id = $bikeId;
        $myBike->nickname = $nickname;
        $myBike->notes = $notes;
        // Only update image_url if provided
        if ($imageUrl !== null) {
            $myBike->image_url = $imageUrl;
        }
        $this->myBikeRepository->update($myBike);
    }

    public function delete(int $id): void
    {
        $this->myBikeRepository->delete($id);
    }
}

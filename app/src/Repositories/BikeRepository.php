<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\BikeModel;

class BikeRepository extends Repository implements IBikeRepository
{
    public function getAll(): array
    {
        $sql = 'SELECT id, brand, model, year, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url, created_at FROM bikes ORDER BY brand, model';
        $result = $this->getConnection()->query($sql);
        return $result->fetchAll(\PDO::FETCH_CLASS, BikeModel::class);
    }

    public function findById(int $id): ?BikeModel
    {
        $sql = 'SELECT id, brand, model, year, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url, created_at FROM bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(BikeModel::class);
        return $result ?: null;
    }
}

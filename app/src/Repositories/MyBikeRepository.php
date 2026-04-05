<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\MyBikeModel;

class MyBikeRepository extends Repository implements IMyBikeRepository
{
    public function findByUserId(int $userId): array
    {
        $sql = 'SELECT id, user_id, bike_id, nickname, notes, image_url, created_at, updated_at 
                FROM my_bikes WHERE user_id = :user_id ORDER BY created_at DESC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_CLASS, MyBikeModel::class);
    }

    public function findById(int $id): ?MyBikeModel
    {
        $sql = 'SELECT id, user_id, bike_id, nickname, notes, image_url, created_at, updated_at 
                FROM my_bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(MyBikeModel::class);
        return $result ?: null;
    }

    public function create(MyBikeModel $myBike): void
    {
        $sql = 'INSERT INTO my_bikes (user_id, bike_id, nickname, notes, image_url) 
                VALUES (:user_id, :bike_id, :nickname, :notes, :image_url)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $myBike->user_id, \PDO::PARAM_INT);
        $stmt->bindValue(':bike_id', $myBike->bike_id, \PDO::PARAM_INT);
        $stmt->bindValue(':nickname', $myBike->nickname);
        $stmt->bindValue(':notes', $myBike->notes);
        $stmt->bindValue(':image_url', $myBike->image_url);
        $stmt->execute();
    }

    public function update(MyBikeModel $myBike): void
    {
        $sql = 'UPDATE my_bikes SET bike_id = :bike_id, nickname = :nickname, notes = :notes, image_url = :image_url 
                WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $myBike->id, \PDO::PARAM_INT);
        $stmt->bindValue(':bike_id', $myBike->bike_id, \PDO::PARAM_INT);
        $stmt->bindValue(':nickname', $myBike->nickname);
        $stmt->bindValue(':notes', $myBike->notes);
        $stmt->bindValue(':image_url', $myBike->image_url);
        $stmt->execute();
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM my_bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
    }
}

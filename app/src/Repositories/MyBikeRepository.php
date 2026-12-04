<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\MyBikeModel;

class MyBikeRepository extends Repository implements IMyBikeRepository
{
    private const SELECT = 'id, user_id, bike_id, nickname, notes, stack_mm, reach_mm, head_tube_angle, seat_tube_angle,
        purchased_on, last_service_on, weight_kg, groupset, wheelset, tires, crank_length_mm, stem_length_mm, handlebar_width_mm,
        stem_angle_deg, spacers_mm, saddle_height_mm, saddle_setback_mm, bar_reach_mm, cockpit,
        build_key, build_size, parts_json, image_url, created_at, updated_at';

    public function findByUserId(int $userId): array
    {
        $sql = 'SELECT ' . self::SELECT . ' FROM my_bikes WHERE user_id = :user_id ORDER BY created_at DESC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_CLASS, MyBikeModel::class);
    }

    public function findById(int $id): ?MyBikeModel
    {
        $sql = 'SELECT ' . self::SELECT . ' FROM my_bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(MyBikeModel::class);
        return $result ?: null;
    }

    public function create(MyBikeModel $myBike): int
    {
        $sql = 'INSERT INTO my_bikes (user_id, bike_id, nickname, notes, stack_mm, reach_mm, head_tube_angle, seat_tube_angle,
            purchased_on, last_service_on, weight_kg, groupset, wheelset, tires, crank_length_mm, stem_length_mm, handlebar_width_mm,
            stem_angle_deg, spacers_mm, saddle_height_mm, saddle_setback_mm, bar_reach_mm, cockpit, build_key, build_size, parts_json, image_url)
            VALUES (:user_id, :bike_id, :nickname, :notes, :stack_mm, :reach_mm, :head_tube_angle, :seat_tube_angle,
            :purchased_on, :last_service_on, :weight_kg, :groupset, :wheelset, :tires, :crank_length_mm, :stem_length_mm, :handlebar_width_mm,
            :stem_angle_deg, :spacers_mm, :saddle_height_mm, :saddle_setback_mm, :bar_reach_mm, :cockpit, :build_key, :build_size, :parts_json, :image_url)';
        $stmt = $this->getConnection()->prepare($sql);
        $this->bindCommon($stmt, $myBike, true);
        $stmt->execute();
        return (int) $this->getConnection()->lastInsertId();
    }

    public function countByUserId(int $userId): int
    {
        $sql = 'SELECT COUNT(*) FROM my_bikes WHERE user_id = :user_id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function update(MyBikeModel $myBike): void
    {
        $sql = 'UPDATE my_bikes SET bike_id = :bike_id, nickname = :nickname, notes = :notes,
            stack_mm = :stack_mm, reach_mm = :reach_mm, head_tube_angle = :head_tube_angle, seat_tube_angle = :seat_tube_angle,
            purchased_on = :purchased_on, last_service_on = :last_service_on, weight_kg = :weight_kg,
            groupset = :groupset, wheelset = :wheelset, tires = :tires, crank_length_mm = :crank_length_mm,
            stem_length_mm = :stem_length_mm, handlebar_width_mm = :handlebar_width_mm,
            stem_angle_deg = :stem_angle_deg, spacers_mm = :spacers_mm, saddle_height_mm = :saddle_height_mm,
            saddle_setback_mm = :saddle_setback_mm, bar_reach_mm = :bar_reach_mm, cockpit = :cockpit,
            build_key = :build_key, build_size = :build_size, parts_json = :parts_json, image_url = :image_url
            WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $myBike->id, \PDO::PARAM_INT);
        $this->bindCommon($stmt, $myBike, false);
        $stmt->execute();
    }

    /**
     * @param \PDOStatement $stmt
     */
    private function bindCommon($stmt, MyBikeModel $m, bool $forInsert): void
    {
        if ($m->bike_id === null) {
            $stmt->bindValue(':bike_id', null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':bike_id', $m->bike_id, \PDO::PARAM_INT);
        }
        $stmt->bindValue(':nickname', $m->nickname);
        $stmt->bindValue(':notes', $m->notes);
        $this->bindNullableInt($stmt, ':stack_mm', $m->stack_mm ?? null);
        $this->bindNullableInt($stmt, ':reach_mm', $m->reach_mm ?? null);
        $this->bindNullableDecimal($stmt, ':head_tube_angle', $m->head_tube_angle ?? null);
        $this->bindNullableDecimal($stmt, ':seat_tube_angle', $m->seat_tube_angle ?? null);
        $this->bindNullableDate($stmt, ':purchased_on', $m->purchased_on ?? null);
        $this->bindNullableDate($stmt, ':last_service_on', $m->last_service_on ?? null);
        $this->bindNullableDecimal($stmt, ':weight_kg', $m->weight_kg ?? null);
        $stmt->bindValue(':groupset', $m->groupset);
        $stmt->bindValue(':wheelset', $m->wheelset);
        $stmt->bindValue(':tires', $m->tires);
        $this->bindNullableDecimal($stmt, ':crank_length_mm', $m->crank_length_mm ?? null);
        $this->bindNullableInt($stmt, ':stem_length_mm', $m->stem_length_mm ?? null);
        $this->bindNullableInt($stmt, ':handlebar_width_mm', $m->handlebar_width_mm ?? null);
        $this->bindNullableDecimal($stmt, ':stem_angle_deg', $m->stem_angle_deg ?? null);
        $this->bindNullableInt($stmt, ':spacers_mm', $m->spacers_mm ?? null);
        $this->bindNullableInt($stmt, ':saddle_height_mm', $m->saddle_height_mm ?? null);
        $this->bindNullableInt($stmt, ':saddle_setback_mm', $m->saddle_setback_mm ?? null);
        $this->bindNullableInt($stmt, ':bar_reach_mm', $m->bar_reach_mm ?? null);
        $stmt->bindValue(':cockpit', $m->cockpit, $m->cockpit === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        foreach (['build_key', 'build_size', 'parts_json'] as $k) {
            $stmt->bindValue(':' . $k, $m->$k, $m->$k === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':image_url', $m->image_url, $m->image_url === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);

        if ($forInsert) {
            $stmt->bindValue(':user_id', $m->user_id, \PDO::PARAM_INT);
        }
    }

    private function bindNullableInt(\PDOStatement $stmt, string $param, $value): void
    {
        if ($value === null || $value === '') {
            $stmt->bindValue($param, null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($param, (int) $value, \PDO::PARAM_INT);
        }
    }

    private function bindNullableDecimal(\PDOStatement $stmt, string $param, $value): void
    {
        if ($value === null || $value === '') {
            $stmt->bindValue($param, null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($param, (string) (float) $value);
        }
    }

    private function bindNullableDate(\PDOStatement $stmt, string $param, $value): void
    {
        if ($value === null || $value === '') {
            $stmt->bindValue($param, null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($param, (string) $value);
        }
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM my_bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
    }
}

<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\BikeModel;

class BikeRepository extends Repository implements IBikeRepository
{
    public function getAll(): array
    {
        $sql = 'SELECT id, brand, model, category, year, year_to, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url, wheel_size, source_url, data_note, checked_on, created_at FROM bikes ORDER BY brand, model, id';
        $result = $this->getConnection()->query($sql);
        return $result->fetchAll(\PDO::FETCH_CLASS, BikeModel::class);
    }

    public function findFiltered(array $filters): array
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $brand = isset($filters['brand']) ? trim((string) $filters['brand']) : '';
        $modelExact = isset($filters['model']) ? trim((string) $filters['model']) : '';
        $category = isset($filters['category']) ? trim((string) $filters['category']) : '';
        $uniqueModel = !empty($filters['unique_model']) && $modelExact === '';
        $sort = $filters['sort'] ?? 'brand';
        $order = strtoupper((string) ($filters['order'] ?? 'ASC'));
        if ($order !== 'ASC' && $order !== 'DESC') {
            $order = 'ASC';
        }

        $allowedSort = ['id', 'brand', 'model', 'year', 'stack_mm', 'reach_mm', 'category', 'created_at'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'brand';
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 12)));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(brand LIKE :search OR model LIKE :search2)';
            $params[':search'] = '%' . $search . '%';
            $params[':search2'] = '%' . $search . '%';
        }
        if ($brand !== '') {
            $where[] = 'brand = :brand';
            $params[':brand'] = $brand;
        }
        if ($modelExact !== '') {
            $where[] = 'model = :modelExact';
            $params[':modelExact'] = $modelExact;
        }
        if ($category !== '') {
            $where[] = 'category = :category';
            $params[':category'] = $category;
        }

        $whereSql = $where === [] ? '1=1' : implode(' AND ', $where);

        if ($uniqueModel) {
            $countSql = "SELECT COUNT(*) FROM (SELECT 1 AS x FROM bikes WHERE $whereSql GROUP BY brand, model) cnt";
        } else {
            $countSql = "SELECT COUNT(*) FROM bikes WHERE $whereSql";
        }
        $stmt = $this->getConnection()->prepare($countSql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $selectCols = 'id, brand, model, category, year, year_to, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url, wheel_size, source_url, data_note, checked_on, created_at';
        $selectColsB = 'b.id, b.brand, b.model, b.category, b.year, b.year_to, b.frame_size, b.stack_mm, b.reach_mm, b.head_tube_angle, 
                b.seat_tube_angle, b.chainstay_length_mm, b.wheelbase_mm, b.front_center_mm, b.bb_drop_mm, 
                b.trail_mm, b.fork_offset_mm, b.image_url, b.wheel_size, b.source_url, b.data_note, b.checked_on, b.created_at';
        if ($uniqueModel) {
            $sql = "SELECT $selectColsB FROM bikes b
                INNER JOIN (
                    SELECT MIN(id) AS id FROM bikes WHERE $whereSql GROUP BY brand, model
                ) pick ON b.id = pick.id
                ORDER BY b.$sort $order, b.model ASC, b.id ASC LIMIT :limit OFFSET :offset";
        } else {
            $sql = "SELECT $selectCols FROM bikes WHERE $whereSql
                ORDER BY $sort $order, model ASC, id ASC LIMIT :limit OFFSET :offset";
        }
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $bikes = $stmt->fetchAll(\PDO::FETCH_CLASS, BikeModel::class);

        return ['bikes' => $bikes, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function findById(int $id): ?BikeModel
    {
        $sql = 'SELECT id, brand, model, category, year, year_to, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url, wheel_size, source_url, data_note, checked_on, created_at FROM bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(BikeModel::class);
        return $result ?: null;
    }

    public function findFrameSizeOptionsByBrandModel(string $brand, string $model): array
    {
        $sql = 'SELECT id, frame_size FROM bikes WHERE brand = :brand AND model = :model ORDER BY id ASC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':brand', $brand);
        $stmt->bindValue(':model', $model);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'frame_size' => $row['frame_size'] !== null && $row['frame_size'] !== '' ? (string) $row['frame_size'] : null,
            ];
        }

        return $out;
    }

    public function findAllByBrandAndModel(string $brand, string $model): array
    {
        $sql = 'SELECT id, brand, model, category, year, year_to, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url, wheel_size, source_url, data_note, checked_on, created_at FROM bikes 
                WHERE brand = :brand AND model = :model ORDER BY id ASC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':brand', $brand);
        $stmt->bindValue(':model', $model);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_CLASS, BikeModel::class);
    }

    public function create(BikeModel $bike): int
    {
        $sql = 'INSERT INTO bikes (brand, model, category, year, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, image_url) VALUES 
                (:brand, :model, :category, :year, :frame_size, :stack_mm, :reach_mm, :head_tube_angle, 
                :seat_tube_angle, :chainstay_length_mm, :wheelbase_mm, :front_center_mm, :bb_drop_mm, 
                :trail_mm, :fork_offset_mm, :image_url)';
        $stmt = $this->getConnection()->prepare($sql);
        $this->bindBikeParams($stmt, $bike, false);
        $stmt->execute();
        return (int) $this->getConnection()->lastInsertId();
    }

    public function update(BikeModel $bike): void
    {
        $sql = 'UPDATE bikes SET brand = :brand, model = :model, category = :category, year = :year, frame_size = :frame_size,
                stack_mm = :stack_mm, reach_mm = :reach_mm, head_tube_angle = :head_tube_angle,
                seat_tube_angle = :seat_tube_angle, chainstay_length_mm = :chainstay_length_mm, wheelbase_mm = :wheelbase_mm,
                front_center_mm = :front_center_mm, bb_drop_mm = :bb_drop_mm, trail_mm = :trail_mm, fork_offset_mm = :fork_offset_mm,
                image_url = :image_url WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $this->bindBikeParams($stmt, $bike, true);
        $stmt->execute();
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM bikes WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    private function bindBikeParams(\PDOStatement $stmt, BikeModel $bike, bool $includeId): void
    {
        if ($includeId) {
            $stmt->bindValue(':id', $bike->id, \PDO::PARAM_INT);
        }
        $stmt->bindValue(':brand', $bike->brand);
        $stmt->bindValue(':model', $bike->model);
        $stmt->bindValue(':category', $bike->category ?? 'road');
        $this->bindNullableInt($stmt, ':year', $bike->year);
        $stmt->bindValue(':frame_size', $bike->frame_size, $bike->frame_size === null || $bike->frame_size === '' ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $this->bindNullableInt($stmt, ':stack_mm', $bike->stack_mm);
        $this->bindNullableInt($stmt, ':reach_mm', $bike->reach_mm);
        $stmt->bindValue(':head_tube_angle', $bike->head_tube_angle, $bike->head_tube_angle === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':seat_tube_angle', $bike->seat_tube_angle, $bike->seat_tube_angle === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $this->bindNullableInt($stmt, ':chainstay_length_mm', $bike->chainstay_length_mm);
        $this->bindNullableInt($stmt, ':wheelbase_mm', $bike->wheelbase_mm);
        $this->bindNullableInt($stmt, ':front_center_mm', $bike->front_center_mm);
        $this->bindNullableInt($stmt, ':bb_drop_mm', $bike->bb_drop_mm);
        $stmt->bindValue(':trail_mm', $bike->trail_mm, $bike->trail_mm === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $this->bindNullableInt($stmt, ':fork_offset_mm', $bike->fork_offset_mm);
        $stmt->bindValue(':image_url', $bike->image_url, $bike->image_url === null || $bike->image_url === '' ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
    }

    private function bindNullableInt(\PDOStatement $stmt, string $name, ?int $value): void
    {
        if ($value === null) {
            $stmt->bindValue($name, null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($name, $value, \PDO::PARAM_INT);
        }
    }
}

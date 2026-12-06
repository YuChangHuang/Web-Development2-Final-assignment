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
                trail_mm, fork_offset_mm, seat_tube_mm, seat_tube_measure, top_tube_eff_mm, head_tube_mm, bb_height_mm, standover_mm, fork_length_mm, tyre_mm, tyre_max_mm, detail_source_url, image_url, wheel_size, source_url, data_note, checked_on, created_at FROM bikes ORDER BY brand, model, id';
        $result = $this->getConnection()->query($sql);
        return $result->fetchAll(\PDO::FETCH_CLASS, BikeModel::class);
    }

    public function findFiltered(array $filters): array
    {
        $modelExact = isset($filters['model']) ? trim((string) $filters['model']) : '';
        $uniqueModel = !empty($filters['unique_model']) && $modelExact === '';
        $sort = $filters['sort'] ?? 'brand';
        $order = strtoupper((string) ($filters['order'] ?? 'ASC'));
        if ($order !== 'ASC' && $order !== 'DESC') {
            $order = 'ASC';
        }

        $allowedSort = ['id', 'brand', 'model', 'year', 'stack_mm', 'reach_mm', 'category', 'created_at', 'newest'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'brand';
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 12)));
        $offset = ($page - 1) * $perPage;

        [$where, $params] = $this->buildWhere($filters);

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
                trail_mm, fork_offset_mm, seat_tube_mm, seat_tube_measure, top_tube_eff_mm, head_tube_mm, bb_height_mm, standover_mm, fork_length_mm, tyre_mm, tyre_max_mm, detail_source_url, image_url, wheel_size, source_url, data_note, checked_on, created_at';
        $selectColsB = 'b.id, b.brand, b.model, b.category, b.year, b.year_to, b.frame_size, b.stack_mm, b.reach_mm, b.head_tube_angle, 
                b.seat_tube_angle, b.chainstay_length_mm, b.wheelbase_mm, b.front_center_mm, b.bb_drop_mm, 
                b.trail_mm, b.fork_offset_mm, b.seat_tube_mm, b.seat_tube_measure, b.top_tube_eff_mm, b.head_tube_mm, b.bb_height_mm, b.standover_mm, b.fork_length_mm, b.tyre_mm, b.tyre_max_mm, b.detail_source_url, b.image_url, b.wheel_size, b.source_url, b.data_note, b.checked_on, b.created_at';
        if ($uniqueModel) {
            $sql = "SELECT $selectColsB FROM bikes b
                INNER JOIN (
                    SELECT MIN(id) AS id FROM bikes WHERE $whereSql GROUP BY brand, model
                ) pick ON b.id = pick.id
                ORDER BY " . $this->orderSql($sort, $order, 'b.') . ", b.model ASC, b.id ASC LIMIT :limit OFFSET :offset";
        } else {
            $sql = "SELECT $selectCols FROM bikes WHERE $whereSql
                ORDER BY " . $this->orderSql($sort, $order, '') . ", model ASC, id ASC LIMIT :limit OFFSET :offset";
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

    /**
     * WHERE parts shared by the list and the filter counts. `brand` and `category` take one value or
     * several separated by commas; `year` keeps models whose chart covers that model year
     * (year to year_to, or just year when year_to is empty).
     *
     * @param list<string> $skip filter keys to leave out (used for the counts next to each option)
     * @return array{0: list<string>, 1: array<string, mixed>}
     */
    private function buildWhere(array $filters, array $skip = []): array
    {
        $where = [];
        $params = [];
        $get = static fn (string $k): string => in_array($k, $skip, true) ? '' : trim((string) ($filters[$k] ?? ''));

        $search = $get('search');
        if ($search !== '') {
            // Every word must appear in the brand, the model or the name of a version sold on it
            // ("s-works sl8" finds the Tarmac SL8 through its "S-Works Tarmac SL8" builds).
            $words = array_slice(preg_split('/\s+/', $search) ?: [], 0, 6);
            foreach ($words as $i => $w) {
                $where[] = "(bikes.brand LIKE :sw{$i}a OR bikes.model LIKE :sw{$i}b OR EXISTS (SELECT 1 FROM bike_builds bb
                    WHERE bb.brand = bikes.brand AND bb.model = bikes.model AND bb.build_name LIKE :sw{$i}c))";
                $params[":sw{$i}a"] = $params[":sw{$i}b"] = $params[":sw{$i}c"] = '%' . $w . '%';
            }
        }
        foreach (['brand', 'category'] as $col) {
            $values = array_values(array_filter(array_map('trim', explode(',', $get($col))), static fn ($v) => $v !== ''));
            if ($values === []) {
                continue;
            }
            $names = [];
            foreach (array_slice($values, 0, 30) as $i => $v) {
                $names[] = ":{$col}{$i}";
                $params[":{$col}{$i}"] = $v;
            }
            $where[] = "$col IN (" . implode(', ', $names) . ')';
        }
        $model = $get('model');
        if ($model !== '') {
            $where[] = 'model = :modelExact';
            $params[':modelExact'] = $model;
        }
        $year = (int) $get('year');
        if ($year > 0) {
            $where[] = 'year <= :yearA AND COALESCE(year_to, year) >= :yearB';
            $params[':yearA'] = $params[':yearB'] = $year;
        }

        return [$where, $params];
    }

    private function orderSql(string $sort, string $order, string $prefix): string
    {
        if ($sort === 'newest') {
            return "COALESCE({$prefix}year_to, {$prefix}year) DESC, {$prefix}year DESC, {$prefix}brand ASC";
        }

        return "{$prefix}{$sort} {$order}";
    }

    /**
     * How many models each filter option would show, given the other filters already chosen.
     *
     * @return array{brands: list<array{value: string, count: int}>, categories: list<array{value: string, count: int}>, years: list<array{value: int, count: int}>}
     */
    public function findFacets(array $filters): array
    {
        $db = $this->getConnection();
        $run = function (string $sql, array $params) use ($db): array {
            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        };
        $whereFor = function (array $skip) use ($filters): array {
            [$where, $params] = $this->buildWhere($filters, $skip);

            return [$where === [] ? '1=1' : implode(' AND ', $where), $params];
        };

        $out = ['brands' => [], 'categories' => [], 'years' => []];
        foreach (['brands' => 'brand', 'categories' => 'category'] as $key => $col) {
            [$w, $p] = $whereFor([$col]);
            foreach ($run("SELECT $col AS v, COUNT(DISTINCT brand, model) AS c FROM bikes WHERE $w GROUP BY $col ORDER BY $col", $p) as $row) {
                $out[$key][] = ['value' => (string) $row['v'], 'count' => (int) $row['c']];
            }
        }

        [$w, $p] = $whereFor(['year']);
        $rows = $run("SELECT DISTINCT brand, model, year, COALESCE(year_to, year) AS last_year FROM bikes WHERE $w AND year IS NOT NULL", $p);
        $years = [];
        foreach ($rows as $row) {
            for ($y = (int) $row['year']; $y <= (int) $row['last_year'] && $y <= (int) $row['year'] + 20; $y++) {
                $years[$y] = ($years[$y] ?? 0) + 1;
            }
        }
        krsort($years);
        foreach ($years as $y => $c) {
            $out['years'][] = ['value' => (int) $y, 'count' => $c];
        }

        return $out;
    }

    public function findById(int $id): ?BikeModel
    {
        $sql = 'SELECT id, brand, model, category, year, year_to, frame_size, stack_mm, reach_mm, head_tube_angle, 
                seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, 
                trail_mm, fork_offset_mm, seat_tube_mm, seat_tube_measure, top_tube_eff_mm, head_tube_mm, bb_height_mm, standover_mm, fork_length_mm, tyre_mm, tyre_max_mm, detail_source_url, image_url, wheel_size, source_url, data_note, checked_on, created_at FROM bikes WHERE id = :id';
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
                trail_mm, fork_offset_mm, seat_tube_mm, seat_tube_measure, top_tube_eff_mm, head_tube_mm, bb_height_mm, standover_mm, fork_length_mm, tyre_mm, tyre_max_mm, detail_source_url, image_url, wheel_size, source_url, data_note, checked_on, created_at FROM bikes 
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

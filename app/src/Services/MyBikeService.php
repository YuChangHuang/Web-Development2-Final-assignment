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

    public function countByUserId(int $userId): int
    {
        return $this->myBikeRepository->countByUserId($userId);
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
        return $this->createFromModel($myBike);
    }

    public function createFromModel(MyBikeModel $m): MyBikeModel
    {
        $newId = $this->myBikeRepository->create($m);
        $created = $this->myBikeRepository->findById($newId);
        return $created ?? $m;
    }

    public function save(MyBikeModel $m): void
    {
        $this->myBikeRepository->update($m);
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
        $myBike->image_url = $imageUrl;
        $this->myBikeRepository->update($myBike);
    }

    public function delete(int $id): void
    {
        $this->myBikeRepository->delete($id);
    }

    /**
     * The parts on a saved bike: its stock build (if the rider picked one) with their changes on top.
     *
     * @return array{build: ?array, parts: list<array>, effective: array, modified_count: int}
     */
    public function partsOf(MyBikeModel $m, ?BikeBuildService $builds = null): array
    {
        $build = ($builds ?? new BikeBuildService())->find($m->build_key, $m->build_size);
        $overrides = $m->parts_json !== null ? (json_decode($m->parts_json, true) ?: []) : BikeParts::fromLegacy($m);
        $state = BikeParts::resolve($build['parts'] ?? [], BikeParts::clean($overrides), $build['unverified'] ?? [], $build['estimated'] ?? []);
        return ['build' => $build] + $state;
    }

    /** Writes the parts on the bike into the older one-number-per-column fields, which other pages still read. */
    public static function syncLegacyColumns(MyBikeModel $m, array $effective): void
    {
        foreach (BikeParts::LEGACY_COLUMNS as $path => $col) {
            [$p, $f] = explode('.', $path);
            $v = $effective[$p][$f] ?? null;
            $m->$col = match ($col) {
                'stem_angle_deg', 'crank_length_mm' => $v === null ? null : (float) $v,
                'groupset', 'wheelset', 'cockpit' => $v === null ? null : (string) $v,
                default => $v === null ? null : (int) round((float) $v),
            };
        }
        $t = $effective['tyres'] ?? [];
        $tyre = trim(($t['model'] ?? '') . (isset($t['width_mm']) ? ', ' . $t['width_mm'] . ' mm' : ''), ' ,');
        $m->tires = $tyre !== '' ? mb_substr($tyre, 0, 120) : null;
    }
}

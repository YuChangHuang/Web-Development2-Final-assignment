<?php

namespace App\Repositories;

use App\Framework\Repository;

class FeedbackRepository extends Repository
{
    public function addFit(int $bikeId, string $answer, ?int $predictedBikeId, ?int $heightCm, ?int $inseamCm): void
    {
        $this->getConnection()
            ->prepare('INSERT INTO fit_feedback (bike_id, answer, predicted_bike_id, height_cm, inseam_cm) VALUES (?, ?, ?, ?, ?)')
            ->execute([$bikeId, $answer, $predictedBikeId, $heightCm, $inseamCm]);
    }

    public function addBikeRequest(string $brand, string $model, ?string $note): void
    {
        $this->getConnection()
            ->prepare('INSERT INTO bike_requests (brand, model, note) VALUES (?, ?, ?)')
            ->execute([$brand, $model, $note]);
    }

    /** @return list<array<string, mixed>> newest first */
    public function latestFit(int $limit = 50): array
    {
        $sql = 'SELECT f.id, f.answer, f.height_cm, f.inseam_cm, f.created_at, b.brand, b.model, b.frame_size,
                       p.frame_size AS predicted_size
                FROM fit_feedback f JOIN bikes b ON b.id = f.bike_id LEFT JOIN bikes p ON p.id = f.predicted_bike_id
                ORDER BY f.id DESC LIMIT ' . max(1, min(200, $limit));
        return $this->getConnection()->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** @return list<array{brand: string, model: string, n: int, last: string}> most requested first */
    public function requestSummary(int $limit = 50): array
    {
        $sql = 'SELECT MIN(brand) AS brand, MIN(model) AS model, COUNT(*) AS n, MAX(created_at) AS last
                FROM bike_requests GROUP BY LOWER(brand), LOWER(model) ORDER BY n DESC, last DESC LIMIT ' . max(1, min(200, $limit));
        return array_map(static fn ($r) => $r + ['n' => (int) $r['n']], $this->getConnection()->query($sql)->fetchAll(\PDO::FETCH_ASSOC));
    }
}

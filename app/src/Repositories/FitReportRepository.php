<?php

namespace App\Repositories;

use App\Framework\Repository;

class FitReportRepository extends Repository
{
    public function create(int $userId, array $measurements, array $results): int
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO fit_reports (user_id, measurements, results) VALUES (:user_id, :m, :r)'
        );
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':m', json_encode($measurements, JSON_THROW_ON_ERROR));
        $stmt->bindValue(':r', json_encode($results, JSON_THROW_ON_ERROR));
        $stmt->execute();
        return (int) $this->getConnection()->lastInsertId();
    }

    /** @return array<int, array{id: int, created_at: string}> newest first */
    public function listForUser(int $userId): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id, created_at FROM fit_reports WHERE user_id = :user_id ORDER BY id DESC'
        );
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map(
            static fn ($r) => ['id' => (int) $r['id'], 'created_at' => $r['created_at']],
            $stmt->fetchAll(\PDO::FETCH_ASSOC)
        );
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id, measurements, results, created_at FROM fit_reports WHERE id = :id AND user_id = :user_id'
        );
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'created_at' => $row['created_at'],
            'measurements' => json_decode($row['measurements'], true),
            // Older reports stored only the list of blocks.
            'results' => self::normalise(json_decode($row['results'], true)),
        ];
    }

    /**
     * Version 2 reports (the rider's own bike, part by part) are returned as saved. Older reports listed
     * catalogue bikes and are brought into one shape so they still display.
     */
    private static function normalise(mixed $results): array
    {
        if (is_array($results) && array_is_list($results)) {
            return ['blocks' => $results, 'tips' => [], 'own_bikes' => []];
        }
        if (is_array($results) && ($results['version'] ?? 1) >= 2) {
            return $results;
        }
        return [
            'blocks' => $results['blocks'] ?? [],
            'tips' => $results['tips'] ?? [],
            'own_bikes' => $results['own_bikes'] ?? [],
        ];
    }
}

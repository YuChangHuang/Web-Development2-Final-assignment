<?php

namespace App\Repositories;

use App\Framework\Repository;

/**
 * Video fit checks. Only the numbers measured in the rider's browser are stored (joint angles,
 * positions, quality flags, the angle curves); the video and its frames never reach the server.
 */
class VideoCheckRepository extends Repository
{
    public function create(int $userId, ?int $myBikeId, array $result): int
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO video_checks (user_id, my_bike_id, mode, result) VALUES (:u, :b, :m, :r)'
        );
        $stmt->bindValue(':u', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':b', $myBikeId, $myBikeId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':m', (string) ($result['mode'] ?? 'markerless'));
        $stmt->bindValue(':r', json_encode($result, JSON_THROW_ON_ERROR));
        $stmt->execute();
        return (int) $this->getConnection()->lastInsertId();
    }

    /** @return list<array<string, mixed>> newest first */
    public function listForUser(int $userId, ?int $myBikeId = null): array
    {
        $sql = 'SELECT id, my_bike_id, mode, result, created_at FROM video_checks WHERE user_id = :u'
            . ($myBikeId !== null ? ' AND my_bike_id = :b' : '') . ' ORDER BY id DESC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':u', $userId, \PDO::PARAM_INT);
        if ($myBikeId !== null) {
            $stmt->bindValue(':b', $myBikeId, \PDO::PARAM_INT);
        }
        $stmt->execute();
        return array_map([self::class, 'row'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** Latest check of one bike that passed the quality checks, or the latest at all. */
    public function latestForBike(int $userId, int $myBikeId): ?array
    {
        $list = $this->listForUser($userId, $myBikeId);
        foreach ($list as $c) {
            if (($c['result']['quality']['ok'] ?? false) === true) {
                return $c;
            }
        }
        return $list[0] ?? null;
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id, my_bike_id, mode, result, created_at FROM video_checks WHERE id = :id AND user_id = :u'
        );
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':u', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::row($row) : null;
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->getConnection()->prepare('DELETE FROM video_checks WHERE id = :id AND user_id = :u');
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':u', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    private static function row(array $r): array
    {
        return [
            'id' => (int) $r['id'],
            'my_bike_id' => $r['my_bike_id'] !== null ? (int) $r['my_bike_id'] : null,
            'mode' => $r['mode'],
            'result' => json_decode($r['result'], true),
            'created_at' => $r['created_at'],
        ];
    }
}

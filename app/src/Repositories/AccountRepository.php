<?php

namespace App\Repositories;

use App\Framework\Repository;

/** Everything stored about one user, for the data export and account deletion. */
class AccountRepository extends Repository
{
    /** @return array<string, mixed> */
    public function exportData(int $userId): array
    {
        return [
            'account' => $this->one(
                'SELECT id, username, email, role, premium_until, created_at FROM users WHERE id = :id',
                $userId
            ),
            'body_measurements' => $this->one(
                'SELECT height_cm, inseam_cm, arm_span_cm, shoulder_width_cm, weight_kg, sternum_height_cm, arm_length_cm,
                        thigh_length_cm, toe_touch, plank, riding_style, flexibility, experience, pain,
                        consent_at, created_at, updated_at
                 FROM body_measurements WHERE user_id = :id',
                $userId
            ),
            'my_bikes' => $this->all(
                'SELECT id, bike_id, nickname, notes, stack_mm, reach_mm, head_tube_angle, seat_tube_angle, purchased_on,
                        last_service_on, weight_kg, groupset, wheelset, tires, crank_length_mm, stem_length_mm,
                        handlebar_width_mm, image_url, created_at, updated_at
                 FROM my_bikes WHERE user_id = :id ORDER BY id',
                $userId
            ),
            'payments' => $this->all(
                'SELECT stripe_checkout_session_id, amount_cents, currency, status, created_at
                 FROM stripe_payments WHERE user_id = :id ORDER BY id',
                $userId
            ),
            // Numbers from video fit checks (angles, curves, positions); the videos are never stored.
            'video_checks' => array_map(
                static fn (array $r) => ['result' => json_decode((string) $r['result'], true)] + $r,
                $this->all(
                    'SELECT id, my_bike_id, mode, result, created_at
                     FROM video_checks WHERE user_id = :id ORDER BY id',
                    $userId
                )
            ),
        ];
    }

    /** @return string[] image URLs of the user's bikes */
    public function bikeImageUrls(int $userId): array
    {
        $stmt = $this->getConnection()->prepare('SELECT image_url FROM my_bikes WHERE user_id = :id AND image_url IS NOT NULL');
        $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Deletes the user with their measurements and bikes. Payment records stay for the tax records,
     * without the link to the user.
     */
    public function deleteUser(int $userId): void
    {
        $db = $this->getConnection();
        $db->beginTransaction();
        try {
            foreach ([
                'UPDATE stripe_payments SET user_id = NULL WHERE user_id = :id',
                'DELETE FROM body_measurements WHERE user_id = :id',
                'DELETE FROM my_bikes WHERE user_id = :id',
                'DELETE FROM users WHERE id = :id',
            ] as $sql) {
                $stmt = $db->prepare($sql);
                $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
                $stmt->execute();
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    private function one(string $sql, int $id): ?array
    {
        $rows = $this->all($sql, $id);
        return $rows[0] ?? null;
    }

    private function all(string $sql, int $id): array
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}

<?php

namespace App\Repositories;

use App\Framework\Repository;

class StripePaymentRepository extends Repository
{
    public function record(int $userId, string $sessionId, int $amountCents, string $currency, string $status): void
    {
        $sql = 'INSERT INTO stripe_payments (user_id, stripe_checkout_session_id, amount_cents, currency, status) 
                VALUES (:user_id, :sid, :amount, :currency, :status)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':sid', $sessionId);
        $stmt->bindValue(':amount', $amountCents, \PDO::PARAM_INT);
        $stmt->bindValue(':currency', $currency);
        $stmt->bindValue(':status', $status);
        try {
            $stmt->execute();
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                return;
            }
            throw $e;
        }
    }

    public function hasSession(string $sessionId): bool
    {
        $sql = 'SELECT COUNT(*) FROM stripe_payments WHERE stripe_checkout_session_id = :sid';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':sid', $sessionId);
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    }
}

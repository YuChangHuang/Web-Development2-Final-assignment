<?php

namespace App\Repositories;

use App\Framework\Repository;

/**
 * Payments and what they unlock, in one transaction so a payment is never counted twice
 * (the buyer's return to the site and Stripe's webhook can both arrive for the same checkout).
 */
class PremiumRepository extends Repository
{
    /**
     * Records the payment and grants the product. Returns false when this checkout was already handled.
     */
    public function recordAndGrant(
        int $userId,
        string $sessionId,
        string $product,
        int $amountCents,
        string $currency,
        ?string $paymentIntent,
        int $passMonths
    ): bool {
        $db = $this->getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'INSERT IGNORE INTO stripe_payments
                    (user_id, stripe_checkout_session_id, amount_cents, currency, status, product, stripe_payment_intent)
                 VALUES (:user_id, :sid, :amount, :currency, \'paid\', :product, :pi)'
            );
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':sid', $sessionId);
            $stmt->bindValue(':amount', $amountCents, \PDO::PARAM_INT);
            $stmt->bindValue(':currency', $currency);
            $stmt->bindValue(':product', $product);
            $stmt->bindValue(':pi', $paymentIntent, $paymentIntent === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return false;
            }

            if ($product === 'pass') {
                // A renewal adds the months to what is left, not to today.
                $sql = 'UPDATE users SET premium_until = DATE_ADD(GREATEST(COALESCE(premium_until, NOW()), NOW()), INTERVAL '
                    . (int) $passMonths . ' MONTH) WHERE id = :id';
            } else {
                $sql = 'UPDATE users SET report_credits = report_credits + 1 WHERE id = :id';
            }
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
            $stmt->execute();

            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Takes back what a refunded payment unlocked. Returns false when the payment is unknown or already refunded.
     * A report already made with a refunded credit stays (the credit just can't go below zero).
     */
    public function refund(string $paymentIntent, int $passMonths): bool
    {
        $db = $this->getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'SELECT id, user_id, product FROM stripe_payments
                 WHERE stripe_payment_intent = :pi AND status = \'paid\' FOR UPDATE'
            );
            $stmt->bindValue(':pi', $paymentIntent);
            $stmt->execute();
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                $db->rollBack();
                return false;
            }
            $db->prepare('UPDATE stripe_payments SET status = \'refunded\' WHERE id = :id')->execute([':id' => $row['id']]);
            if ($row['user_id'] !== null) {
                $sql = $row['product'] === 'pass'
                    ? 'UPDATE users SET premium_until = DATE_SUB(premium_until, INTERVAL ' . (int) $passMonths . ' MONTH) WHERE id = :id AND premium_until IS NOT NULL'
                    : 'UPDATE users SET report_credits = GREATEST(report_credits - 1, 0) WHERE id = :id';
                $db->prepare($sql)->execute([':id' => $row['user_id']]);
            }
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** Uses one single-report credit. Returns false when there is none. */
    public function useReportCredit(int $userId): bool
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE users SET report_credits = report_credits - 1 WHERE id = :id AND report_credits > 0'
        );
        $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    public function returnReportCredit(int $userId): void
    {
        $stmt = $this->getConnection()->prepare('UPDATE users SET report_credits = report_credits + 1 WHERE id = :id');
        $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
    }
}

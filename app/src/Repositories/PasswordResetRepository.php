<?php

namespace App\Repositories;

use App\Framework\Repository;

class PasswordResetRepository extends Repository
{
    public function create(int $userId, string $tokenHash, int $ttlSeconds): void
    {
        $db = $this->getConnection();
        // One live link per account: a new request replaces the old one.
        $db->prepare('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW()')->execute([$userId]);
        $db->prepare('INSERT INTO password_resets (token_hash, user_id, expires_at) VALUES (?, ?, NOW() + INTERVAL ? SECOND)')
            ->execute([$tokenHash, $userId, $ttlSeconds]);
    }

    /** The user id for a valid, unexpired token, or null. */
    public function findUserId(string $tokenHash): ?int
    {
        $stmt = $this->getConnection()->prepare('SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at >= NOW()');
        $stmt->execute([$tokenHash]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function deleteForUser(int $userId): void
    {
        $this->getConnection()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$userId]);
    }
}

<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\UserModel;

class UserRepository extends Repository implements IUserRepository
{
    public function findByUsername(string $username): ?UserModel
    {
        $sql = 'SELECT id, username, email, password_hash, role, premium_until, report_credits, created_at FROM users WHERE username = :username';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        $result = $stmt->fetchObject(UserModel::class);
        return $result ?: null;
    }

    public function findByEmail(string $email): ?UserModel
    {
        $sql = 'SELECT id, username, email, password_hash, role, premium_until, report_credits, created_at FROM users WHERE email = :email';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        $result = $stmt->fetchObject(UserModel::class);
        return $result ?: null;
    }

    public function findById(int $id): ?UserModel
    {
        $sql = 'SELECT id, username, email, password_hash, role, premium_until, report_credits, created_at FROM users WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(UserModel::class);
        return $result ?: null;
    }

    public function create(UserModel $user): void
    {
        $sql = 'INSERT INTO users (username, email, password_hash, role, premium_until) VALUES (:username, :email, :password_hash, :role, :premium_until)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':username', $user->username);
        $stmt->bindValue(':email', $user->email);
        $stmt->bindValue(':password_hash', $user->password_hash);
        $stmt->bindValue(':role', $user->role ?? 'user');
        $stmt->bindValue(':premium_until', $user->premium_until, $user->premium_until === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->execute();
    }

    public function updatePremiumUntil(int $userId, ?string $premiumUntilIso): void
    {
        $sql = 'UPDATE users SET premium_until = :premium_until WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':premium_until', $premiumUntilIso);
        $stmt->execute();
    }

    public function updatePasswordHash(int $userId, string $hash): void
    {
        $stmt = $this->getConnection()->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $stmt->bindValue(':id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':h', $hash);
        $stmt->execute();
    }
}

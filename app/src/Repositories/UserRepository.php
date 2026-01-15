<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\UserModel;

class UserRepository extends Repository implements IUserRepository
{
    public function findByUsername(string $username): ?UserModel
    {
        $sql = 'SELECT id, username, email, password_hash, created_at FROM users WHERE username = :username';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        $result = $stmt->fetchObject(UserModel::class);
        return $result ?: null;
    }

    public function findByEmail(string $email): ?UserModel
    {
        $sql = 'SELECT id, username, email, password_hash, created_at FROM users WHERE email = :email';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        $result = $stmt->fetchObject(UserModel::class);
        return $result ?: null;
    }

    public function findById(int $id): ?UserModel
    {
        $sql = 'SELECT id, username, email, password_hash, created_at FROM users WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(UserModel::class);
        return $result ?: null;
    }

    public function create(UserModel $user): void
    {
        $sql = 'INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':username', $user->username);
        $stmt->bindValue(':email', $user->email);
        $stmt->bindValue(':password_hash', $user->password_hash);
        $stmt->execute();
    }
}

<?php

namespace App\Repositories;

use App\Models\UserModel;

interface IUserRepository
{
    public function findByUsername(string $username): ?UserModel;
    public function findByEmail(string $email): ?UserModel;
    public function findById(int $id): ?UserModel;
    public function create(UserModel $user): void;

    public function updatePremiumUntil(int $userId, ?string $premiumUntilIso): void;
}

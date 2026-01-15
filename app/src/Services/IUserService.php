<?php

namespace App\Services;

use App\Models\UserModel;

interface IUserService
{
    public function register(string $username, string $email, string $password): ?UserModel;
    public function login(string $username, string $password): ?UserModel;
    public function findById(int $id): ?UserModel;
}

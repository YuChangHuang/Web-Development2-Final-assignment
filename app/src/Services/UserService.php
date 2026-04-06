<?php

namespace App\Services;

use App\Repositories\IUserRepository;
use App\Repositories\UserRepository;
use App\Models\UserModel;

class UserService implements IUserService
{
    private IUserRepository $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    public function register(string $username, string $email, string $password): ?UserModel
    {
        if ($this->userRepository->findByUsername($username)) {
            return null;
        }
        if ($this->userRepository->findByEmail($email)) {
            return null;
        }

        $user = new UserModel();
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_DEFAULT);
        $user->role = 'user';
        $user->premium_until = null;

        $this->userRepository->create($user);
        return $this->userRepository->findByUsername($username);
    }

    public function login(string $username, string $password): ?UserModel
    {
        $user = $this->userRepository->findByUsername($username);
        if (!$user) {
            return null;
        }

        if (password_verify($password, $user->password_hash)) {
            return $user;
        }

        return null;
    }

    public function findById(int $id): ?UserModel
    {
        return $this->userRepository->findById($id);
    }
}

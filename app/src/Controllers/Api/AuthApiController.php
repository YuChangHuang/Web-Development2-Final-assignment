<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Services\PremiumHelper;
use App\Services\UserService;

class AuthApiController extends ApiController
{
    private UserService $userService;

    public function __construct()
    {
        parent::__construct();
        $this->userService = new UserService();
    }

    public function register($vars = []): void
    {
        $body = JsonInput::parseBody();
        $username = trim((string) ($body['username'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($username === '' || $email === '' || $password === '') {
            $this->jsonError('username, email and password are required', 400);
        }
        if (strlen($password) < 6) {
            $this->jsonError('Password must be at least 6 characters', 400);
        }

        $user = $this->userService->register($username, $email, $password);
        if ($user === null) {
            $this->jsonError('Username or email already exists', 409);
        }

        $token = $this->jwt->createToken($user);
        $this->jsonResponse([
            'token' => $token,
            'user' => $this->userPublic($user),
        ], 201);
    }

    public function login($vars = []): void
    {
        $body = JsonInput::parseBody();
        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        if ($username === '' || $password === '') {
            $this->jsonError('username and password are required', 400);
        }

        $user = $this->userService->login($username, $password);
        if ($user === null) {
            $this->jsonError('Invalid username or password', 401);
        }

        $token = $this->jwt->createToken($user);
        $this->jsonResponse([
            'token' => $token,
            'user' => $this->userPublic($user),
        ]);
    }

    public function me($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->jsonResponse(['user' => $this->userPublic($user)]);
    }

    /**
     * Logout is client-side: discard the JWT. This endpoint documents that contract.
     */
    public function logout($vars = []): void
    {
        $this->requireAuthUser();
        $this->jsonResponse([
            'message' => 'Token discarded on the client. No server-side session is kept.',
        ]);
    }

    private function userPublic(\App\Models\UserModel $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role ?? 'user',
            'premium' => PremiumHelper::isPremium($user),
            'premium_until' => $user->premium_until,
            'report_credits' => $user->report_credits,
        ];
    }
}

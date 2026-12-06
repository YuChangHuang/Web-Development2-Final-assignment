<?php

namespace App\Controllers\Api;

use App\Config;
use App\Framework\JsonInput;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Services\Mailer;
use App\Services\PremiumHelper;
use App\Services\RateLimiter;
use App\Services\UserService;

class AuthApiController extends ApiController
{
    private UserService $userService;

    public function __construct()
    {
        parent::__construct();
        $this->userService = new UserService();
    }

    private const MIN_PASSWORD = 8;
    private const LOGIN_WINDOW = 900;
    private const RESET_TTL = 3600;

    public function register($vars = []): void
    {
        RateLimiter::hit('register', 5, 3600) || $this->jsonError('Too many sign-ups from here. Please try again in an hour.', 429);
        $body = JsonInput::parseBody();
        $username = trim((string) ($body['username'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($username === '' || $email === '' || $password === '') {
            $this->jsonError('username, email and password are required', 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonError('Please enter a valid email address', 400);
        }
        if (strlen($password) < self::MIN_PASSWORD) {
            $this->jsonError(sprintf('Password must be at least %d characters', self::MIN_PASSWORD), 400);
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
        // Per address: slows down guessing one account; per visitor: slows down trying many.
        $tooMany = !RateLimiter::hit('login_account', 8, self::LOGIN_WINDOW, $username)
            | !RateLimiter::hit('login', 30, self::LOGIN_WINDOW);
        if ($tooMany) {
            $this->jsonError('Too many login attempts. Please wait 15 minutes, or reset your password.', 429);
        }

        $user = $this->userService->login($username, $password);
        if ($user === null) {
            $this->jsonError('Invalid username or password', 401);
        }
        RateLimiter::clear('login_account', self::LOGIN_WINDOW, $username);

        $token = $this->jwt->createToken($user);
        $this->jsonResponse([
            'token' => $token,
            'user' => $this->userPublic($user),
        ]);
    }

    /**
     * POST /api/auth/forgot {email}. Always the same answer, so it does not reveal which emails have an account.
     */
    public function forgot($vars = []): void
    {
        RateLimiter::hit('forgot', 5, 3600) || $this->jsonError('Too many requests from here. Please try again in an hour.', 429);
        $email = trim((string) (JsonInput::parseBody()['email'] ?? ''));
        $answer = ['message' => 'If an account uses that email, we have sent it a link to choose a new password. The link works for one hour.'];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse($answer);
        }
        $user = (new UserRepository())->findByEmail($email);
        if ($user !== null && RateLimiter::hit('forgot_account', 3, 3600, $email)) {
            $token = bin2hex(random_bytes(32));
            (new PasswordResetRepository())->create((int) $user->id, hash('sha256', $token), self::RESET_TTL);
            $link = Config::appPublicUrl() . '/reset-password?token=' . $token;
            Mailer::send(
                $user->email,
                'Choose a new Ride Lab password',
                "Hello {$user->username},\n\nSomeone (hopefully you) asked to reset the password of your Ride Lab account.\n"
                . "Choose a new password here, within one hour:\n\n$link\n\n"
                . "If you did not ask for this, ignore this email: your password stays the same.\n\nRide Lab"
            );
        }
        $this->jsonResponse($answer);
    }

    /** POST /api/auth/reset {token, password} → logs the user in with the new password. */
    public function reset($vars = []): void
    {
        RateLimiter::hit('reset', 20, 3600) || $this->jsonError('Too many attempts. Please try again later.', 429);
        $body = JsonInput::parseBody();
        $token = (string) ($body['token'] ?? '');
        $password = (string) ($body['password'] ?? '');
        if (strlen($password) < self::MIN_PASSWORD) {
            $this->jsonError(sprintf('Password must be at least %d characters', self::MIN_PASSWORD), 400);
        }
        $resets = new PasswordResetRepository();
        $userId = preg_match('/^[a-f0-9]{64}$/', $token) ? $resets->findUserId(hash('sha256', $token)) : null;
        if ($userId === null) {
            $this->jsonError('This link has expired or was already used. Ask for a new one.', 400);
        }
        (new UserRepository())->updatePasswordHash($userId, password_hash($password, PASSWORD_DEFAULT));
        $resets->deleteForUser($userId);
        $user = $this->userService->findById($userId);
        $this->jsonResponse(['token' => $this->jwt->createToken($user), 'user' => $this->userPublic($user)]);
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

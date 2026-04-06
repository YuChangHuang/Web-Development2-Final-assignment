<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Framework\Cors;
use App\Models\UserModel;
use App\Services\JwtService;
use App\Services\UserService;

class ApiController extends BaseController
{
    protected JwtService $jwt;
    private UserService $users;

    public function __construct()
    {
        Cors::sendHeaders();
        $this->jwt = new JwtService();
        $this->users = new UserService();
    }

    protected function bearerToken(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(\S+)/', $h, $m)) {
            return $m[1];
        }
        return null;
    }

    protected function optionalUser(): ?UserModel
    {
        $t = $this->bearerToken();
        if ($t === null) {
            return null;
        }
        $payload = $this->jwt->decode($t);
        if ($payload === null || !isset($payload->sub)) {
            return null;
        }
        return $this->users->findById((int) $payload->sub);
    }

    /** 401 JSON if missing; renamed to avoid PHP override clash with BaseController::requireAuth(): void */
    protected function requireAuthUser(): UserModel
    {
        $u = $this->optionalUser();
        if ($u === null) {
            $this->jsonError('Authentication required', 401);
        }
        return $u;
    }

    protected function requireAdmin(UserModel $u): void
    {
        if (($u->role ?? 'user') !== 'admin') {
            $this->jsonError('Forbidden', 403);
        }
    }

    /**
     * @param array<string, mixed> $extra
     */
    protected function jsonError(string $message, int $code, array $extra = []): void
    {
        $this->jsonResponse(array_merge(['error' => $message], $extra), $code);
    }
}

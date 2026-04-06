<?php

namespace App\Services;

use App\Config;
use App\Models\UserModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    public function createToken(UserModel $user): string
    {
        $now = time();
        $payload = [
            'sub' => $user->id,
            'role' => $user->role,
            'iat' => $now,
            'exp' => $now + Config::jwtTtlSeconds(),
        ];
        return JWT::encode($payload, Config::jwtSecret(), 'HS256');
    }

    /** @return object{sub:int, role:string, iat:int, exp:int}|null */
    public function decode(string $token): ?object
    {
        try {
            $decoded = JWT::decode($token, new Key(Config::jwtSecret(), 'HS256'));
            return $decoded;
        } catch (\Throwable $e) {
            return null;
        }
    }
}

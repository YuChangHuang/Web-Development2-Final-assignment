<?php

namespace App\Framework;

use App\Config;

class Cors
{
    public static function sendHeaders(): void
    {
        $origin = Config::corsAllowedOrigin();
        if ($origin === '') {
            return; // same-origin only
        }
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Max-Age: 86400');
    }

    public static function handlePreflight(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS' && Config::corsAllowedOrigin() !== '') {
            self::sendHeaders();
            http_response_code(204);
            exit;
        }
    }
}

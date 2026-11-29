<?php

namespace App\Controllers;

use App\Repositories\HealthRepository;

/**
 * GET /api/health for uptime monitoring (UptimeRobot or similar): 200 when PHP and the database
 * work, 503 otherwise. Says nothing else, so it is safe to leave public.
 */
class HealthController
{
    public function check($vars = []): void
    {
        try {
            $ok = (new HealthRepository())->ok();
        } catch (\Throwable $e) {
            error_log('Health check failed: ' . $e->getMessage());
            $ok = false;
        }
        http_response_code($ok ? 200 : 503);
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode(['status' => $ok ? 'ok' : 'down']);
        exit;
    }
}

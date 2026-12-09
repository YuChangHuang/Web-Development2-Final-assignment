<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Framework\Cors;
use App\Models\UserModel;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\JwtService;
use App\Services\MeasurementValidator;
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

    /** 401 JSON if missing */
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
     * The rider to score for: measurements in the request when there are any (guests keep theirs
     * in the browser), otherwise the saved ones. Ends the request with 401/404/422 when neither works.
     *
     * @param array<string, mixed> $src
     */
    protected function riderFromRequest(array $src, ?UserModel $user): array
    {
        if (isset($src['height_cm']) && $src['height_cm'] !== '') {
            $m = [];
            foreach (array_keys(MeasurementValidator::RANGES) as $k) {
                $m[$k] = isset($src[$k]) && $src[$k] !== '' ? $src[$k] : null;
            }
            $check = MeasurementValidator::check($m);
            if ($check['errors'] !== []) {
                $this->jsonError('Please check your measurements.', 422, ['errors' => $check['errors']]);
            }
            return FitAnalysisService::rider($m + [
                'riding_style' => $src['riding_style'] ?? null,
                'flexibility' => $src['flexibility'] ?? null,
                'experience' => $src['experience'] ?? null,
                'pain' => $src['pain'] ?? null,
                'toe_touch' => $src['toe_touch'] ?? null,
                'plank' => $src['plank'] ?? null,
            ]);
        }
        if ($user === null) {
            $this->jsonError('Send your measurements, or log in to use your saved ones.', 401);
        }
        $saved = (new BodyMeasurementService())->getByUserId((int) $user->id);
        if ($saved === null) {
            $this->jsonError('Body measurements not found. Please add your measurements first.', 404);
        }
        return FitAnalysisService::rider($saved);
    }

    /**
     * @param array<string, mixed> $extra
     */
    protected function jsonError(string $message, int $code, array $extra = []): void
    {
        $this->jsonResponse(array_merge(['error' => $message], $extra), $code);
    }
}

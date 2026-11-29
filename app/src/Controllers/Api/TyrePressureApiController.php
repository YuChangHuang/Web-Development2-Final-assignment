<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Services\TyrePressureCalculator;

/**
 * Free tool, no login needed. The page fills in the rider weight from the profile when there is one.
 */
class TyrePressureApiController extends ApiController
{
    public function calculate($vars = []): void
    {
        $body = $_SERVER['REQUEST_METHOD'] === 'POST' ? JsonInput::parseBody() : $_GET;

        $num = static fn (string $k): ?float => isset($body[$k]) && $body[$k] !== '' && is_numeric($body[$k]) ? (float) $body[$k] : null;
        $bool = static fn (string $k, bool $default): bool => isset($body[$k])
            ? filter_var($body[$k], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default
            : $default;

        $rider = $num('rider_weight_kg');
        if ($rider === null || $rider < 30 || $rider > 200) {
            $this->jsonError('rider_weight_kg must be between 30 and 200', 400);
        }
        $width = $num('tyre_width_mm') ?? $num('tyre_width');
        if ($width === null || $width < 18 || $width > 80) {
            $this->jsonError('tyre_width_mm must be between 18 and 80', 400);
        }
        $bikeWeight = $num('bike_weight_kg');
        if ($bikeWeight !== null && ($bikeWeight < 4 || $bikeWeight > 40)) {
            $this->jsonError('bike_weight_kg must be between 4 and 40', 400);
        }
        $luggage = $num('luggage_kg');
        if ($luggage !== null && ($luggage < 0 || $luggage > 60)) {
            $this->jsonError('luggage_kg must be between 0 and 60', 400);
        }
        $rim = $num('rim_internal_mm');
        if ($rim !== null && ($rim < 12 || $rim > 45)) {
            $this->jsonError('rim_internal_mm must be between 12 and 45', 400);
        }

        $result = (new TyrePressureCalculator())->calculate([
            'rider_weight_kg' => $rider,
            'bike_weight_kg' => $bikeWeight,
            'luggage_kg' => $luggage,
            'bike_type' => (string) ($body['bike_type'] ?? 'road'),
            'tyre_width_mm' => $width,
            'rim_internal_mm' => $rim,
            'tubeless' => $bool('tubeless', true),
            'hookless' => $bool('hookless', false),
            'surface' => (string) ($body['surface'] ?? ''),
            'wet' => $bool('wet', false),
        ]);
        $this->jsonResponse($result);
    }
}

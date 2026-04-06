<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Services\BodyMeasurementService;
use App\Services\PremiumHelper;
use App\Services\TyrePressureCalculator;

class TyrePressureApiController extends ApiController
{
    private BodyMeasurementService $bodyMeasurementService;
    private TyrePressureCalculator $calculator;

    public function __construct()
    {
        parent::__construct();
        $this->bodyMeasurementService = new BodyMeasurementService();
        $this->calculator = new TyrePressureCalculator();
    }

    public function calculate($vars = []): void
    {
        $user = $this->optionalUser();
        $body = $_SERVER['REQUEST_METHOD'] === 'POST' ? JsonInput::parseBody() : $_GET;

        $tyreWidth = isset($body['tyre_width']) ? (float) $body['tyre_width'] : 25.0;
        $terrain = isset($body['terrain']) ? (string) $body['terrain'] : 'road';
        $tyreBrand = isset($body['tyre_brand']) ? (string) $body['tyre_brand'] : '';

        if ($tyreWidth < 18 || $tyreWidth > 60) {
            $this->jsonError('tyre_width must be between 18 and 60 mm', 400);
        }

        $premium = $user !== null && PremiumHelper::isPremium($user);

        if ($user !== null) {
            $measurement = $this->bodyMeasurementService->getByUserId((int) $user->id);
            if ($measurement === null) {
                $this->jsonError('Add body measurements first, or call this endpoint as a guest with rider_weight_kg', 404);
            }
            $result = $this->calculator->calculate($measurement, $tyreWidth, $terrain, $tyreBrand);
            $result['mode'] = 'profile';
            if ($premium) {
                $result['detailed_recommendations'] = $this->calculator->premiumTips(
                    (float) $result['front_pressure_psi'],
                    $terrain
                );
            } else {
                $result['detailed_recommendations'] = [];
                $result['premium_locked'] = true;
                $result['upgrade_hint'] = 'Premium adds terrain-specific pressure tips and coaching notes.';
            }
            $this->jsonResponse($result);
            return;
        }

        $weight = isset($body['rider_weight_kg']) ? (float) $body['rider_weight_kg'] : 0.0;
        if ($weight <= 0 || $weight > 200) {
            $this->jsonError('For guest mode, rider_weight_kg is required (1–200)', 400);
        }

        $result = $this->calculator->calculateForGuestWeight($weight, $tyreWidth, $terrain, $tyreBrand);
        $result['mode'] = 'guest';
        $result['detailed_recommendations'] = [];
        $result['hint'] = 'Log in with saved body measurements for more accurate pressure without typing weight each time.';
        $this->jsonResponse($result);
    }
}

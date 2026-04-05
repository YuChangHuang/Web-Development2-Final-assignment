<?php

namespace App\Controllers;

use App\Services\IBodyMeasurementService;
use App\Services\BodyMeasurementService;
use App\Framework\Session;

class BodyMeasurementController extends BaseController
{
    private IBodyMeasurementService $bodyMeasurementService;

    public function __construct()
    {
        $this->bodyMeasurementService = new BodyMeasurementService();
        $this->requireAuth();
    }

    public function index($vars = [])
    {
        $userId = Session::getUserId();
        $measurement = $this->bodyMeasurementService->getByUserId($userId);
        require __DIR__ . '/../Views/body_measurements/index.php';
    }

    public function create($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                require __DIR__ . '/../Views/body_measurements/form.php';
                return;
            }

            $heightCm = (float)($_POST['height_cm'] ?? 0);
            $inseamCm = (float)($_POST['inseam_cm'] ?? 0);
            $armSpanCm = (float)($_POST['arm_span_cm'] ?? 0);
            $shoulderWidthCm = (float)($_POST['shoulder_width_cm'] ?? 0);
            $weightKg = !empty($_POST['weight_kg']) ? (float)$_POST['weight_kg'] : null;

            if ($heightCm <= 0 || $inseamCm <= 0 || $armSpanCm <= 0 || $shoulderWidthCm <= 0) {
                Session::flash('error', 'All measurements must be greater than 0');
                require __DIR__ . '/../Views/body_measurements/form.php';
                return;
            }

            if ($weightKg !== null && $weightKg <= 0) {
                Session::flash('error', 'Weight must be greater than 0 if provided');
                require __DIR__ . '/../Views/body_measurements/form.php';
                return;
            }

            $userId = Session::getUserId();
            $this->bodyMeasurementService->createOrUpdate($userId, $heightCm, $inseamCm, $armSpanCm, $shoulderWidthCm, $weightKg);
            Session::flash('success', 'Body measurements saved successfully');
            header('Location: /body-measurements');
            exit;
        }

        $userId = Session::getUserId();
        $measurement = $this->bodyMeasurementService->getByUserId($userId);
        require __DIR__ . '/../Views/body_measurements/form.php';
    }

    public function delete($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                header('Location: /body-measurements');
                exit;
            }

            $userId = Session::getUserId();
            $measurement = $this->bodyMeasurementService->getByUserId($userId);
            if ($measurement && $measurement->id) {
                $this->bodyMeasurementService->delete($measurement->id);
                Session::flash('success', 'Body measurements deleted');
            }
        }

        header('Location: /body-measurements');
        exit;
    }
}

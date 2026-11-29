<?php

namespace App\Models;

class BodyMeasurementModel
{
    public ?int $id = null;
    public int $user_id;
    public ?float $height_cm = null;
    public ?float $inseam_cm = null;
    public ?float $arm_span_cm = null;
    public ?float $shoulder_width_cm = null;
    public ?float $weight_kg = null;
    public string $riding_style = 'sport';
    public string $flexibility = 'medium';
    public string $experience = 'some';
    /** Comma-separated list from FitAnalysisService::PAIN, or null. */
    public ?string $pain = null;
    public ?string $consent_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;
}

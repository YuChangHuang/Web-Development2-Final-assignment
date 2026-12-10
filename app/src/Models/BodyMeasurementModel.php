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
    /** Floor to the sternal notch, barefoot (cm). */
    public ?float $sternum_height_cm = null;
    /** Acromion to the centre of the fist, arm straight forward (cm). */
    public ?float $arm_length_cm = null;
    /** Seated buttock–knee length: wall behind the buttocks to the front of the knee (cm). */
    public ?float $thigh_length_cm = null;
    /** Standing toe touch: fingertips gt20 / 10_20 / lt10 cm above the floor, or floor. */
    public ?string $toe_touch = null;
    /** Forearm plank held steadily: lt30 / 30_60 / 60_90 / gt90 seconds. */
    public ?string $plank = null;
    public string $riding_style = 'sport';
    public string $flexibility = 'medium';
    public string $experience = 'some';
    /** Comma-separated list from FitAnalysisService::PAIN, or null. */
    public ?string $pain = null;
    public ?string $consent_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;
}

<?php

namespace App\Models;

class BodyMeasurementModel
{
    public ?int $id;
    public int $user_id;
    public float $height_cm;
    public float $inseam_cm;
    public float $arm_span_cm;
    public float $shoulder_width_cm;
    public ?float $weight_kg;
    public string $riding_style = 'sport';
    public string $flexibility = 'medium';
    public ?string $created_at;
    public ?string $updated_at;
}

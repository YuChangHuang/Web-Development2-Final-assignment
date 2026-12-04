<?php

namespace App\Models;

class MyBikeModel
{
    public ?int $id;
    public int $user_id;
    public ?int $bike_id;
    public ?string $nickname;
    public ?string $notes;
    /** User-entered geometry (optional; falls back to linked catalogue bike in API). */
    public ?int $stack_mm;
    public ?int $reach_mm;
    public ?float $head_tube_angle;
    public ?float $seat_tube_angle;
    public ?string $purchased_on;
    public ?string $last_service_on;
    public ?float $weight_kg;
    public ?string $groupset;
    public ?string $wheelset;
    public ?string $tires;
    public ?float $crank_length_mm;
    public ?int $stem_length_mm;
    public ?int $handlebar_width_mm;
    /** Fit setup used by the sizing report (all optional). */
    public ?float $stem_angle_deg = null;
    public ?int $spacers_mm = null;
    public ?int $saddle_height_mm = null;
    public ?int $saddle_setback_mm = null;
    public ?int $bar_reach_mm = null;
    /** 'separate' (stem + bar) or 'integrated' (one-piece cockpit). */
    public ?string $cockpit = null;
    /** Stock build the rider picked (bike_builds.build_key + frame size), if any. */
    public ?string $build_key = null;
    public ?string $build_size = null;
    /** JSON of what the rider changed from stock (App\Services\BikeParts); null = saved before parts existed. */
    public ?string $parts_json = null;
    public ?string $image_url;
    public ?string $created_at;
    public ?string $updated_at;
    public ?BikeModel $bike = null;
}

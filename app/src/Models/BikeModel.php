<?php

namespace App\Models;

class BikeModel
{
    public ?int $id;
    public string $brand;
    public string $model;
    public string $category = 'road';
    public ?int $year;
    /** Last model year sold with this geometry (null = only $year). */
    public ?int $year_to = null;
    public ?string $frame_size;
    public ?int $stack_mm;
    public ?int $reach_mm;
    public ?float $head_tube_angle;
    public ?float $seat_tube_angle;
    public ?int $chainstay_length_mm;
    public ?int $wheelbase_mm;
    public ?int $front_center_mm;
    public ?int $bb_drop_mm;
    public ?float $trail_mm;
    public ?int $fork_offset_mm;
    // Full geometry chart (published values; null when the brand does not give them)
    public ?int $seat_tube_mm = null;
    public ?string $seat_tube_measure = null;
    public ?int $top_tube_eff_mm = null;
    public ?int $head_tube_mm = null;
    public ?int $bb_height_mm = null;
    public ?int $standover_mm = null;
    public ?int $fork_length_mm = null;
    public ?int $tyre_mm = null;
    public ?int $tyre_max_mm = null;
    public ?string $detail_source_url = null;
    public ?string $image_url;
    public ?string $wheel_size = null;
    public ?string $source_url = null;
    public ?string $data_note = null;
    public ?string $checked_on = null;
    public ?string $created_at;
}

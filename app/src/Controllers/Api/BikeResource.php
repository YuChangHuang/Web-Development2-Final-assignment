<?php

namespace App\Controllers\Api;

use App\Models\BikeModel;

class BikeResource
{
    /** @return array<string, mixed> */
    public static function toArray(BikeModel $bike): array
    {
        return [
            'id' => $bike->id,
            'brand' => $bike->brand,
            'model' => $bike->model,
            'category' => $bike->category ?? 'road',
            'year' => $bike->year,
            'year_to' => $bike->year_to ?? null,
            'frame_size' => $bike->frame_size,
            'stack_mm' => $bike->stack_mm,
            'reach_mm' => $bike->reach_mm,
            'head_tube_angle' => $bike->head_tube_angle,
            'seat_tube_angle' => $bike->seat_tube_angle,
            'chainstay_length_mm' => $bike->chainstay_length_mm,
            'wheelbase_mm' => $bike->wheelbase_mm,
            'front_center_mm' => $bike->front_center_mm,
            'bb_drop_mm' => $bike->bb_drop_mm,
            'trail_mm' => $bike->trail_mm,
            'fork_offset_mm' => $bike->fork_offset_mm,
            'image_url' => $bike->image_url,
            'wheel_size' => $bike->wheel_size,
            'source_url' => $bike->source_url,
            'data_note' => $bike->data_note,
            'checked_on' => $bike->checked_on,
            'created_at' => $bike->created_at,
        ];
    }
}

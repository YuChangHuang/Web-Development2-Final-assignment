<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Services\IBikeService;
use App\Services\BikeService;

class BikeApiController extends BaseController
{
    private IBikeService $bikeService;

    public function __construct()
    {
        $this->bikeService = new BikeService();
    }

    public function getAll($vars = [])
    {
        $bikes = $this->bikeService->getAll();
        $data = array_map(function($bike) {
            return [
                'id' => $bike->id,
                'brand' => $bike->brand,
                'model' => $bike->model,
                'year' => $bike->year,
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
            ];
        }, $bikes);
        $this->jsonResponse($data);
    }
}

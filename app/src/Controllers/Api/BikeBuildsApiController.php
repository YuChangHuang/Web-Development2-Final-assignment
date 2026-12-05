<?php

namespace App\Controllers\Api;

use App\Services\BikeBuildService;
use App\Services\BikeParts;
use App\Services\BikeService;

/** GET /api/bike-builds: models, years, sizes, stock builds, the parts list and the parts library. */
class BikeBuildsApiController extends ApiController
{
    public function index($vars = []): void
    {
        $this->jsonRevalidated((new BikeBuildService())->catalogue());
    }

    /** GET /api/bikes/{id}/builds: the versions sold on this frame and their stock parts per size. */
    public function forBike($vars = []): void
    {
        $bike = (new BikeService())->findById((int) ($vars['id'] ?? 0));
        if ($bike === null) {
            $this->jsonError('Bike not found', 404);
        }
        $this->jsonRevalidated(['parts_schema' => BikeParts::schema(), 'builds' => (new BikeBuildService())->forBike($bike)]);
    }
}

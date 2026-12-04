<?php

namespace App\Controllers\Api;

use App\Services\BikeBuildService;

/** GET /api/bike-builds: models, years, sizes, stock builds, the parts list and the parts library. */
class BikeBuildsApiController extends ApiController
{
    public function index($vars = []): void
    {
        $this->jsonRevalidated((new BikeBuildService())->catalogue());
    }
}

<?php

namespace App\Controllers\Api;

use App\Services\AffiliateService;
use App\Services\SizeGuideService;

/** JSON for the size guide and model comparison pages (the server renders the same data as HTML first). */
class SizeGuideApiController extends ApiController
{
    /** GET /api/size-guides */
    public function index($vars = []): void
    {
        $out = [];
        foreach ((new SizeGuideService())->models() as $m) {
            $out[] = [
                'slug' => $m['slug'],
                'name' => $m['brand'] . ' ' . $m['model'],
                'brand' => $m['brand'],
                'category' => $m['category'],
                'discipline' => $m['discipline'],
                'image_url' => $m['image_url'],
                'sizes' => count($m['sizes']),
            ];
        }
        header('Cache-Control: public, max-age=600');
        $this->jsonResponse(['data' => $out]);
    }

    /** GET /api/size-guides/{slug} */
    public function show($vars = []): void
    {
        $guide = (new SizeGuideService())->guide((string) ($vars['slug'] ?? ''));
        if ($guide === null) {
            $this->jsonError('Size guide not found', 404);
        }
        $guide['offers'] = (new AffiliateService())->offersForModel($guide['brand'], $guide['model'], $guide['bike_id'], 'guide');
        header('Cache-Control: public, max-age=600');
        $this->jsonResponse(['data' => $guide]);
    }

    /** GET /api/model-compare/{pair} */
    public function compare($vars = []): void
    {
        $c = (new SizeGuideService())->comparison((string) ($vars['pair'] ?? ''));
        if ($c === null) {
            $this->jsonError('Comparison not found', 404);
        }
        header('Cache-Control: public, max-age=600');
        $this->jsonResponse(['data' => $c]);
    }
}

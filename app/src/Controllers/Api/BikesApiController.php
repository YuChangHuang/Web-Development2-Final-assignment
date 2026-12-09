<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Models\BikeModel;
use App\Services\AffiliateService;
use App\Services\BikeBuildService;
use App\Services\BikeService;

class BikesApiController extends ApiController
{
    private BikeService $bikes;

    public function __construct()
    {
        parent::__construct();
        $this->bikes = new BikeService();
    }

    public function index($vars = []): void
    {
        $filters = [
            'search' => $_GET['search'] ?? '',
            'brand' => $_GET['brand'] ?? '',
            'model' => $_GET['model'] ?? '',
            'category' => $_GET['category'] ?? '',
            'year' => $_GET['year'] ?? '',
            'sort' => $_GET['sort'] ?? 'brand',
            'order' => $_GET['order'] ?? 'ASC',
            'page' => isset($_GET['page']) ? (int) $_GET['page'] : 1,
            'per_page' => isset($_GET['per_page']) ? (int) $_GET['per_page'] : 12,
            'unique_model' => isset($_GET['unique_model']) && (string) $_GET['unique_model'] === '1',
        ];
        $result = $this->bikes->listFiltered($filters);
        $data = array_map(static fn ($b) => BikeResource::toArray($b), $result['bikes']);
        $this->jsonResponse([
            'data' => $data,
            'meta' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'per_page' => $result['per_page'],
                'total_pages' => (int) ceil($result['total'] / max(1, $result['per_page'])),
            ],
        ]);
    }

    /** Options for the catalogue filters, each with how many models it would show. */
    public function facets($vars = []): void
    {
        $filters = [];
        foreach (['search', 'brand', 'category', 'year'] as $k) {
            $filters[$k] = is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
        }
        $this->jsonResponse(['data' => $this->bikes->facets($filters)]);
    }

    /**
     * GET /api/bikes/lookup: every model with its sizes, kept small, for type-to-search pickers
     * (Compare). One row per brand + model, sizes in catalogue order.
     */
    public function lookup($vars = []): void
    {
        $models = [];
        foreach ($this->bikes->getAll() as $b) {
            $key = $b->brand . '|' . $b->model;
            if (!isset($models[$key])) {
                $models[$key] = [
                    'brand' => $b->brand,
                    'model' => $b->model,
                    'category' => $b->category ?? 'road',
                    'year' => $b->year !== null ? (int) $b->year : null,
                    'year_to' => $b->year_to !== null ? (int) $b->year_to : null,
                    'image_url' => $b->image_url,
                    'sizes' => [],
                ];
            }
            if ($models[$key]['image_url'] === null && $b->image_url !== null) {
                $models[$key]['image_url'] = $b->image_url;
            }
            $models[$key]['sizes'][] = ['id' => (int) $b->id, 'frame_size' => $b->frame_size];
        }
        header('Cache-Control: public, max-age=300');
        $this->jsonResponse(['data' => array_values($models)]);
    }

    public function show($vars = []): void
    {
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $bike = $this->bikes->findById($id);
        if ($bike === null) {
            $this->jsonError('Bike not found', 404);
        }
        $siblings = $this->bikes->findAllByBrandAndModel($bike->brand, $bike->model);
        $payload = BikeResource::toArray($bike);
        $payload['size_options'] = array_map(static function ($b) {
            return ['id' => (int) $b->id, 'frame_size' => $b->frame_size];
        }, $siblings);
        $payload['variants'] = array_map(static fn ($b) => BikeResource::toArray($b), $siblings);
        $payload['offers'] = (new AffiliateService())->offersForModel($bike->brand, $bike->model, (int) $bike->id, 'detail');
        $from = (int) $bike->year;
        $to = (int) ($bike->year_to ?: $bike->year);
        $payload['versions'] = array_values(array_filter(
            (new BikeBuildService())->versionsForModel($bike->brand, $bike->model),
            static function (array $v) use ($from, $to): bool {
                $gy = $v['geometry_year'] !== null ? (int) $v['geometry_year'] : null;
                if ($gy !== null && $gy >= $from && $gy <= $to) {
                    return true;
                }
                $y = (int) $v['year'];
                $yt = $v['year_to'] !== null ? (int) $v['year_to'] : $y;
                return $y <= $to && $yt >= $from;
            }
        ));
        $this->jsonResponse($payload);
    }

    public function store($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->requireAdmin($user);
        $body = JsonInput::parseBody();
        $bike = $this->hydrateBike(new BikeModel(), $body);
        if ($bike->brand === '' || $bike->model === '') {
            $this->jsonError('brand and model are required', 400);
        }
        $created = $this->bikes->create($bike);
        $this->jsonResponse(BikeResource::toArray($created), 201);
    }

    public function update($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->requireAdmin($user);
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $existing = $this->bikes->findById($id);
        if ($existing === null) {
            $this->jsonError('Bike not found', 404);
        }
        $body = JsonInput::parseBody();
        $bike = $this->hydrateBike($existing, $body);
        $bike->id = $id;
        $updated = $this->bikes->update($bike);
        if ($updated === null) {
            $this->jsonError('Update failed', 500);
        }
        $this->jsonResponse(BikeResource::toArray($updated));
    }

    public function destroy($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->requireAdmin($user);
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        if (!$this->bikes->delete($id)) {
            $this->jsonError('Bike not found', 404);
        }
        $this->jsonResponse(['message' => 'Deleted']);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function hydrateBike(BikeModel $target, array $body): BikeModel
    {
        if (array_key_exists('brand', $body)) {
            $target->brand = trim((string) $body['brand']);
        }
        if (array_key_exists('model', $body)) {
            $target->model = trim((string) $body['model']);
        }
        if (array_key_exists('category', $body)) {
            $target->category = trim((string) $body['category']) ?: 'road';
        }
        foreach ([
            'year' => 'year',
            'frame_size' => 'frame_size',
            'stack_mm' => 'stack_mm',
            'reach_mm' => 'reach_mm',
            'chainstay_length_mm' => 'chainstay_length_mm',
            'wheelbase_mm' => 'wheelbase_mm',
            'front_center_mm' => 'front_center_mm',
            'bb_drop_mm' => 'bb_drop_mm',
            'fork_offset_mm' => 'fork_offset_mm',
        ] as $json => $prop) {
            if (array_key_exists($json, $body) && $body[$json] !== null && $body[$json] !== '') {
                $target->$prop = (int) $body[$json];
            }
        }
        if (array_key_exists('head_tube_angle', $body)) {
            $target->head_tube_angle = $body['head_tube_angle'] === null || $body['head_tube_angle'] === '' ? null : (float) $body['head_tube_angle'];
        }
        if (array_key_exists('seat_tube_angle', $body)) {
            $target->seat_tube_angle = $body['seat_tube_angle'] === null || $body['seat_tube_angle'] === '' ? null : (float) $body['seat_tube_angle'];
        }
        if (array_key_exists('trail_mm', $body)) {
            $target->trail_mm = $body['trail_mm'] === null || $body['trail_mm'] === '' ? null : (float) $body['trail_mm'];
        }
        if (array_key_exists('image_url', $body)) {
            $target->image_url = $body['image_url'] === null ? null : trim((string) $body['image_url']);
        }
        return $target;
    }
}

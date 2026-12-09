<?php

namespace App\Controllers\Api;

use App\Config;
use App\Framework\JsonInput;
use App\Models\MyBikeModel;
use App\Services\BikeBuildService;
use App\Services\BikeParts;
use App\Services\BikeService;
use App\Services\MyBikeService;
use App\Services\VersionPhotoCatalog;
use App\Services\PremiumHelper;

class MyBikesApiController extends ApiController
{
    private MyBikeService $service;
    private BikeService $bikes;

    public function __construct()
    {
        parent::__construct();
        $this->service = new MyBikeService();
        $this->bikes = new BikeService();
    }

    public function index($vars = []): void
    {
        $user = $this->requireAuthUser();
        $list = $this->service->getByUserId((int) $user->id);
        $data = array_map(fn ($m) => $this->serialize($m), $list);
        $this->jsonResponse(['data' => $data]);
    }

    public function show($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $row = $this->service->findById($id);
        if ($row === null || (int) $row->user_id !== (int) $user->id) {
            $this->jsonError('Not found', 404);
        }
        $this->jsonResponse($this->serialize($row));
    }

    public function store($vars = []): void
    {
        $user = $this->requireAuthUser();
        $uid = (int) $user->id;
        $premium = PremiumHelper::isPremium($user);
        $limit = $premium ? Config::premiumMyBikeLimit() : Config::freeMyBikeLimit();
        if ($this->service->countByUserId($uid) >= $limit) {
            $this->jsonError(
                $premium ? sprintf('Maximum of %d bike setups reached', $limit) : sprintf('Free accounts may save up to %d bike setups. The 6-month pass allows %d.', $limit, Config::premiumMyBikeLimit()),
                403
            );
        }

        $body = JsonInput::parseBody();
        $m = new MyBikeModel();
        $m->user_id = $uid;
        $this->applyCreateBody($body, $m);

        $created = $this->service->createFromModel($m);
        $this->jsonResponse($this->serialize($created), 201);
    }

    public function update($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $row = $this->service->findById($id);
        if ($row === null || (int) $row->user_id !== (int) $user->id) {
            $this->jsonError('Not found', 404);
        }
        $body = JsonInput::parseBody();

        if (array_key_exists('image_url', $body) && $body['image_url'] === null && $row->image_url && strpos((string) $row->image_url, '/uploads/bikes/') !== false) {
            self::unlinkUploadedBikeImage((string) $row->image_url);
        }

        $this->applyPatchBody($body, $row);
        $this->service->save($row);
        $fresh = $this->service->findById($id);
        $this->jsonResponse($this->serialize($fresh));
    }

    public function destroy($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $row = $this->service->findById($id);
        if ($row === null || (int) $row->user_id !== (int) $user->id) {
            $this->jsonError('Not found', 404);
        }
        if ($row->image_url && strpos((string) $row->image_url, '/uploads/bikes/') !== false) {
            self::unlinkUploadedBikeImage((string) $row->image_url);
        }
        $this->service->delete($id);
        $this->jsonResponse(['message' => 'Deleted']);
    }

    public function uploadImage($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($vars['id'] ?? 0);
        if ($id < 1) {
            $this->jsonError('Invalid id', 400);
        }
        $row = $this->service->findById($id);
        if ($row === null || (int) $row->user_id !== (int) $user->id) {
            $this->jsonError('Not found', 404);
        }
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== \UPLOAD_ERR_OK) {
            $this->jsonError('No image file or upload failed', 400);
        }

        $file = $_FILES['image'];
        // The saved file's extension comes from the detected type, never from the uploaded
        // file name, so a file called "photo.php" can never be stored as runnable PHP.
        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $finfo = finfo_open(\FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if (!isset($allowedTypes[$mimeType])) {
            $this->jsonError('Invalid file type. Use JPEG, PNG, GIF or WebP.', 400);
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            $this->jsonError('File too large (max 5MB).', 400);
        }

        $extension = $allowedTypes[$mimeType];
        $filename = 'bike_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $uploadDir = __DIR__ . '/../../../public/uploads/bikes/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $uploadPath = $uploadDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $this->jsonError('Could not save file.', 500);
        }

        $newUrl = '/uploads/bikes/' . $filename;
        if ($row->image_url && strpos((string) $row->image_url, '/uploads/bikes/') !== false) {
            self::unlinkUploadedBikeImage((string) $row->image_url);
        }

        $row->image_url = $newUrl;
        $this->service->save($row);
        $fresh = $this->service->findById($id);
        $this->jsonResponse($this->serialize($fresh ?? $row));
    }

    private function applyCreateBody(array $body, MyBikeModel $m): void
    {
        $m->bike_id = isset($body['bike_id']) && $body['bike_id'] !== '' && $body['bike_id'] !== null ? (int) $body['bike_id'] : null;
        $m->nickname = $this->trimOrNull($body['nickname'] ?? null);
        $m->notes = $this->trimOrNull($body['notes'] ?? null);
        $m->stack_mm = $this->intOrNull($body['stack_mm'] ?? null);
        $m->reach_mm = $this->intOrNull($body['reach_mm'] ?? null);
        $m->head_tube_angle = $this->floatOrNull($body['head_tube_angle'] ?? null);
        $m->seat_tube_angle = $this->floatOrNull($body['seat_tube_angle'] ?? null);
        $m->purchased_on = $this->dateOrNull($body['purchased_on'] ?? null);
        $m->last_service_on = $this->dateOrNull($body['last_service_on'] ?? null);
        $m->weight_kg = $this->floatOrNull($body['weight_kg'] ?? null);
        $m->groupset = $this->trimOrNull($body['groupset'] ?? null);
        $m->wheelset = $this->trimOrNull($body['wheelset'] ?? null);
        $m->tires = $this->trimOrNull($body['tires'] ?? null);
        $m->crank_length_mm = $this->floatOrNull($body['crank_length_mm'] ?? null);
        $m->stem_length_mm = $this->intOrNull($body['stem_length_mm'] ?? null);
        $m->handlebar_width_mm = $this->intOrNull($body['handlebar_width_mm'] ?? null);
        $this->applySetup($body, $m, false);
        $m->image_url = $this->safeImageUrl($body['image_url'] ?? null);
        $this->applyParts($body, $m, false);
    }

    private function applyPatchBody(array $body, MyBikeModel $m): void
    {
        if (array_key_exists('bike_id', $body)) {
            $m->bike_id = $body['bike_id'] === null || $body['bike_id'] === '' ? null : (int) $body['bike_id'];
        }
        if (array_key_exists('nickname', $body)) {
            $m->nickname = $this->trimOrNull($body['nickname']);
        }
        if (array_key_exists('notes', $body)) {
            $m->notes = $this->trimOrNull($body['notes']);
        }
        if (array_key_exists('stack_mm', $body)) {
            $m->stack_mm = $this->intOrNull($body['stack_mm']);
        }
        if (array_key_exists('reach_mm', $body)) {
            $m->reach_mm = $this->intOrNull($body['reach_mm']);
        }
        if (array_key_exists('head_tube_angle', $body)) {
            $m->head_tube_angle = $this->floatOrNull($body['head_tube_angle']);
        }
        if (array_key_exists('seat_tube_angle', $body)) {
            $m->seat_tube_angle = $this->floatOrNull($body['seat_tube_angle']);
        }
        if (array_key_exists('purchased_on', $body)) {
            $m->purchased_on = $this->dateOrNull($body['purchased_on']);
        }
        if (array_key_exists('last_service_on', $body)) {
            $m->last_service_on = $this->dateOrNull($body['last_service_on']);
        }
        if (array_key_exists('weight_kg', $body)) {
            $m->weight_kg = $this->floatOrNull($body['weight_kg']);
        }
        if (array_key_exists('groupset', $body)) {
            $m->groupset = $this->trimOrNull($body['groupset']);
        }
        if (array_key_exists('wheelset', $body)) {
            $m->wheelset = $this->trimOrNull($body['wheelset']);
        }
        if (array_key_exists('tires', $body)) {
            $m->tires = $this->trimOrNull($body['tires']);
        }
        if (array_key_exists('crank_length_mm', $body)) {
            $m->crank_length_mm = $this->floatOrNull($body['crank_length_mm']);
        }
        if (array_key_exists('stem_length_mm', $body)) {
            $m->stem_length_mm = $this->intOrNull($body['stem_length_mm']);
        }
        if (array_key_exists('handlebar_width_mm', $body)) {
            $m->handlebar_width_mm = $this->intOrNull($body['handlebar_width_mm']);
        }
        $this->applySetup($body, $m, true);
        if (array_key_exists('image_url', $body)) {
            $v = $body['image_url'];
            $m->image_url = $this->safeImageUrl($v);
        }
        $this->applyParts($body, $m, true);
    }

    /**
     * Stock build and the rider's changes to it. build_key + build_size pick the stock parts (and the
     * frame geometry they come on); parts holds only what the rider changed, so "reset to stock" is
     * simply leaving a field out. The older one-number columns are then filled from the result.
     */
    private function applyParts(array $body, MyBikeModel $m, bool $patch): void
    {
        $hasBuild = array_key_exists('build_key', $body);
        $hasParts = array_key_exists('parts', $body);
        if (!$hasBuild && !$hasParts) {
            return;
        }
        $builds = new BikeBuildService();
        if ($hasBuild) {
            $build = $builds->find($this->trimOrNull($body['build_key']), $this->trimOrNull($body['build_size'] ?? null));
            $m->build_key = $build['build_key'] ?? null;
            $m->build_size = $build['frame_size'] ?? null;
            if ($build !== null) {
                $geometry = $builds->geometryFor($build);
                if ($geometry !== null) {
                    $m->bike_id = (int) $geometry->id;
                }
            }
        }
        if ($hasParts) {
            $m->parts_json = json_encode(BikeParts::clean($body['parts']), JSON_UNESCAPED_UNICODE);
        } elseif ($m->parts_json === null) {
            $m->parts_json = '{}';
        }
        $state = $this->service->partsOf($m, $builds);
        MyBikeService::syncLegacyColumns($m, $state['effective']);
    }

    /** Fit setup fields used by the sizing report, each kept within values that exist on real bikes. */
    private const SETUP_RANGES = [
        'stem_angle_deg' => [-25, 25],
        'spacers_mm' => [0, 80],
        'saddle_height_mm' => [450, 1000],
        'saddle_setback_mm' => [-40, 150],
        'bar_reach_mm' => [50, 120],
    ];

    private function applySetup(array $body, MyBikeModel $m, bool $patch): void
    {
        foreach (self::SETUP_RANGES as $k => [$lo, $hi]) {
            if ($patch && !array_key_exists($k, $body)) {
                continue;
            }
            $v = $k === 'stem_angle_deg' ? $this->floatOrNull($body[$k] ?? null) : $this->intOrNull($body[$k] ?? null);
            $m->$k = $v === null || $v < $lo || $v > $hi ? null : $v;
        }
        if (!$patch || array_key_exists('cockpit', $body)) {
            $c = $body['cockpit'] ?? null;
            $m->cockpit = in_array($c, ['separate', 'integrated'], true) ? $c : null;
        }
    }

    private const UPLOAD_URL_PATTERN = '#^/uploads/bikes/bike_[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$#';

    /** Accept only our own upload paths or an https image link; anything else is dropped. */
    private function safeImageUrl($v): ?string
    {
        $s = $this->trimOrNull($v);
        if ($s === null) {
            return null;
        }
        if (preg_match(self::UPLOAD_URL_PATTERN, $s) || preg_match('#^https://[^\s"\'<>]+$#i', $s)) {
            return mb_substr($s, 0, 500);
        }
        return null;
    }

    private function trimOrNull($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $s = trim((string) $v);
        return $s === '' ? null : $s;
    }

    private function intOrNull($v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        return (int) $v;
    }

    private function floatOrNull($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        return (float) $v;
    }

    private function dateOrNull($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        $s = trim((string) $v);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return null;
        }
        return $s;
    }

    private function serialize(MyBikeModel $m): array
    {
        $bike = null;
        if ($m->bike_id) {
            $bike = $this->bikes->findById((int) $m->bike_id);
        }
        $catalogImg = $bike?->image_url;
        $versionImg = $m->build_key ? (VersionPhotoCatalog::displayFor((string) $m->build_key)['file'] ?? null) : null;
        $display = $m->image_url ?: ($versionImg ?: ($catalogImg ?: null));

        $effStack = $m->stack_mm ?? $bike?->stack_mm;
        $effReach = $m->reach_mm ?? $bike?->reach_mm;
        $effHead = $m->head_tube_angle ?? $bike?->head_tube_angle;
        $effSeat = $m->seat_tube_angle ?? $bike?->seat_tube_angle;

        $out = [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'bike_id' => $m->bike_id,
            'nickname' => $m->nickname,
            'notes' => $m->notes,
            'stack_mm' => $m->stack_mm,
            'reach_mm' => $m->reach_mm,
            'head_tube_angle' => $m->head_tube_angle,
            'seat_tube_angle' => $m->seat_tube_angle,
            'purchased_on' => $m->purchased_on,
            'last_service_on' => $m->last_service_on,
            'weight_kg' => $m->weight_kg,
            'groupset' => $m->groupset,
            'wheelset' => $m->wheelset,
            'tires' => $m->tires,
            'crank_length_mm' => $m->crank_length_mm,
            'stem_length_mm' => $m->stem_length_mm,
            'handlebar_width_mm' => $m->handlebar_width_mm,
            'stem_angle_deg' => $m->stem_angle_deg,
            'spacers_mm' => $m->spacers_mm,
            'saddle_height_mm' => $m->saddle_height_mm,
            'saddle_setback_mm' => $m->saddle_setback_mm,
            'bar_reach_mm' => $m->bar_reach_mm,
            'cockpit' => $m->cockpit,
            'image_url' => $m->image_url,
            'display_image_url' => $display,
            'effective_stack_mm' => $effStack,
            'effective_reach_mm' => $effReach,
            'effective_head_tube_angle' => $effHead,
            'effective_seat_tube_angle' => $effSeat,
            'created_at' => $m->created_at,
            'updated_at' => $m->updated_at,
        ];
        $out['bike'] = $bike ? BikeResource::toArray($bike) : null;

        $parts = $this->service->partsOf($m);
        $build = $parts['build'];
        $out['build_key'] = $m->build_key;
        $out['build_size'] = $m->build_size;
        $out['build'] = $build === null ? null : array_diff_key($build, ['parts' => true]);
        $out['parts'] = $parts['parts'];
        $out['parts_overrides'] = $m->parts_json !== null ? (json_decode($m->parts_json, true) ?: new \stdClass()) : null;
        $out['modified_count'] = $parts['modified_count'];

        return $out;
    }

    public static function unlinkUploadedBikeImage(string $publicUrl): void
    {
        // Only ever delete a file we uploaded ourselves (no "../" tricks).
        if (!preg_match(self::UPLOAD_URL_PATTERN, $publicUrl)) {
            return;
        }
        $path = __DIR__ . '/../../../public' . $publicUrl;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

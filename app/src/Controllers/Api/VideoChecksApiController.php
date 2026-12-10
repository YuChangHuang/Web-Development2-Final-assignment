<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Repositories\FitReportRepository;
use App\Repositories\VideoCheckRepository;
use App\Services\BodyMeasurementService;
use App\Services\FitAnalysisService;
use App\Services\MyBikeService;
use App\Services\OwnBike;
use App\Services\PremiumHelper;
use App\Services\VideoFitAdvice;

/**
 * Video fit checks. The browser does the measuring (frontend/src/utils/videoFit); this stores the
 * numbers and turns them into advice. Anyone can see the knee verdict; the full advice comes with
 * the 6-month pass or once the rider has bought a sizing report.
 */
class VideoChecksApiController extends ApiController
{
    /** Largest result accepted (bytes of JSON): angle curves for 20 s of video fit easily. */
    private const MAX_BYTES = 200000;

    /**
     * POST /api/video-checks  { result, my_bike_id?, bike? (typed in: crank_mm, seat_angle_deg, name),
     *                          measurements? (guests), save? }
     * Logged-in riders' checks are saved; guests get advice back without anything being stored.
     */
    public function store($vars = []): void
    {
        $user = $this->optionalUser();
        $body = JsonInput::parseBody();
        $result = $body['result'] ?? null;
        if (!is_array($result) || !isset($result['angles']) || !is_array($result['angles'])) {
            $this->jsonError('Missing analysis result.', 422);
        }
        $result = self::clean($result);
        if (strlen(json_encode($result)) > self::MAX_BYTES) {
            $this->jsonError('Analysis result too large.', 413);
        }

        $rider = $this->riderFor($body, $user);
        $myBikeId = isset($body['my_bike_id']) && is_numeric($body['my_bike_id']) ? (int) $body['my_bike_id'] : null;
        $crank = isset($result['crank_mm']) && is_numeric($result['crank_mm']) ? (float) $result['crank_mm'] : 172.5;
        $sta = 73.5;
        $own = null;
        $manual = self::manualBike($body['bike'] ?? null);
        if ($manual !== null && $myBikeId === null) {
            // a bike typed in by hand: the crank was already used as the video's scale in the browser
            $crank = $manual['crank_mm'] ?? $crank;
            $sta = $manual['seat_angle_deg'] ?? $sta;
            $result = self::rescale($result, $crank);
            $result['bike_manual'] = $manual;
        }
        if ($user !== null && $myBikeId !== null) {
            $mine = (new MyBikeService())->findById($myBikeId);
            if ($mine === null || (int) $mine->user_id !== (int) $user->id) {
                $this->jsonError('Bike not found', 404);
            }
            $own = OwnBike::load($mine, (int) $user->id);
            [$crank, $sta] = OwnBike::crankAndSeatAngle($own, $rider);
            $result = self::rescale($result, $crank);
        }

        $full = $user !== null && self::hasFullAccess((int) $user->id, $user);
        $id = null;
        if ($user !== null && ($body['save'] ?? true) !== false) {
            $id = (new VideoCheckRepository())->create((int) $user->id, $myBikeId, $result);
        }
        $this->jsonResponse([
            'id' => $id,
            'full' => $full,
            'advice' => VideoFitAdvice::advise($result, $rider, $crank, $sta, $full),
            'bike' => $own
                ? ['name' => $own['name'], 'crank_mm' => $crank, 'seat_angle_deg' => $sta, 'setup' => $own['setup']]
                : ($manual !== null ? ['name' => $manual['name'] ?? '', 'crank_mm' => $crank, 'seat_angle_deg' => $sta, 'manual' => true] : null),
        ], $id !== null ? 201 : 200);
    }

    /**
     * GET /api/video-checks/setup?my_bike_id=  the crank and seat angle the check will use for this
     * bike, and where they come from, so nothing has to be measured on the bike.
     */
    public function setup($vars = []): void
    {
        $user = $this->requireAuthUser();
        $id = (int) ($_GET['my_bike_id'] ?? 0);
        $mine = (new MyBikeService())->findById($id);
        if ($mine === null || (int) $mine->user_id !== (int) $user->id) {
            $this->jsonError('Bike not found', 404);
        }
        $own = OwnBike::load($mine, (int) $user->id);
        [$crank, $sta] = OwnBike::crankAndSeatAngle($own, $this->riderFor([], $user));
        $this->jsonResponse([
            'name' => $own['name'],
            'crank_mm' => $crank,
            'crank_source' => isset($own['setup']['crank_mm']) && is_numeric($own['setup']['crank_mm']) ? 'parts' : 'typical',
            'seat_angle_deg' => $sta,
            'full' => self::hasFullAccess((int) $user->id, $user),
        ]);
    }

    /** GET /api/video-checks?my_bike_id=  the rider's saved checks, newest first, with advice */
    public function index($vars = []): void
    {
        $user = $this->requireAuthUser();
        $myBikeId = isset($_GET['my_bike_id']) && is_numeric($_GET['my_bike_id']) ? (int) $_GET['my_bike_id'] : null;
        $list = (new VideoCheckRepository())->listForUser((int) $user->id, $myBikeId);
        $this->jsonResponse(['data' => array_map(static fn ($c) => [
            'id' => $c['id'],
            'my_bike_id' => $c['my_bike_id'],
            'mode' => $c['mode'],
            'created_at' => $c['created_at'],
            'quality_ok' => (bool) ($c['result']['quality']['ok'] ?? false),
            'knee_bottom' => $c['result']['angles']['knee']['bottom']['median'] ?? null,
        ], $list)]);
    }

    /** GET /api/video-checks/{id} */
    public function show($vars = []): void
    {
        $user = $this->requireAuthUser();
        $c = (new VideoCheckRepository())->findForUser((int) ($vars['id'] ?? 0), (int) $user->id);
        if ($c === null) {
            $this->jsonError('Not found', 404);
        }
        $rider = $this->riderFor([], $user);
        $crank = (float) ($c['result']['crank_mm'] ?? 172.5);
        $sta = (float) ($c['result']['bike_manual']['seat_angle_deg'] ?? 73.5);
        if ($c['my_bike_id'] !== null && ($mine = (new MyBikeService())->findById($c['my_bike_id'])) !== null) {
            [$crank, $sta] = OwnBike::crankAndSeatAngle(OwnBike::load($mine, (int) $user->id), $rider);
        }
        $full = self::hasFullAccess((int) $user->id, $user);
        $this->jsonResponse($c + ['full' => $full, 'advice' => VideoFitAdvice::advise($c['result'], $rider, $crank, $sta, $full)]);
    }

    /** DELETE /api/video-checks/{id} */
    public function destroy($vars = []): void
    {
        $user = $this->requireAuthUser();
        if (!(new VideoCheckRepository())->delete((int) ($vars['id'] ?? 0), (int) $user->id)) {
            $this->jsonError('Not found', 404);
        }
        $this->jsonResponse(['message' => 'Deleted']);
    }

    /** The 6-month pass, an unused report credit, or a report already bought. */
    public static function hasFullAccess(int $userId, $user): bool
    {
        if (PremiumHelper::isPremium($user) || (int) ($user->report_credits ?? 0) > 0) {
            return true;
        }
        return (new FitReportRepository())->listForUser($userId) !== [];
    }

    /** Rider from the request (guests) or the saved measurements; a default rider when neither exists. */
    private function riderFor(array $body, $user): array
    {
        $m = $body['measurements'] ?? null;
        if (is_array($m) && isset($m['height_cm'], $m['inseam_cm'])) {
            return FitAnalysisService::rider($m);
        }
        if ($user !== null && ($saved = (new BodyMeasurementService())->getByUserId((int) $user->id)) !== null) {
            return FitAnalysisService::rider($saved);
        }
        return FitAnalysisService::rider(['height_cm' => 178, 'inseam_cm' => 83.5]);
    }

    /**
     * The crank length sets the video's mm scale. When the bike's crank (from the catalogue build or
     * My bikes) differs from the one the browser used, every distance scales with it; angles don't.
     */
    public static function rescale(array $result, float $crank): array
    {
        $used = (float) ($result['crank_mm'] ?? 0);
        if ($used <= 0 || abs($used - $crank) < 0.25) {
            return $result;
        }
        $k = $crank / $used;
        foreach (($result['positions'] ?? []) as $key => $v) {
            if (is_numeric($v) && (str_ends_with($key, '_mm') || $key === 'mm_per_px')) {
                $result['positions'][$key] = $v * $k;
            }
        }
        foreach (($result['poses'] ?? []) as $phase => $pts) {
            foreach ((array) $pts as $j => $pt) {
                if (is_array($pt) && count($pt) === 2) {
                    $result['poses'][$phase][$j] = [round($pt[0] * $k), round($pt[1] * $k)];
                }
            }
        }
        $result['crank_mm'] = $crank;
        return $result;
    }

    /**
     * A bike typed in by hand instead of picked from My bikes. Values outside what real road and
     * gravel bikes use are dropped, so the defaults (172.5 mm, 73.5°) apply instead.
     *
     * @return array{crank_mm?: float, seat_angle_deg?: float, name?: string}|null
     */
    public static function manualBike($b): ?array
    {
        if (!is_array($b)) {
            return null;
        }
        $out = [];
        $crank = $b['crank_mm'] ?? null;
        if (is_numeric($crank) && $crank >= 145 && $crank <= 185) {
            $out['crank_mm'] = round((float) $crank, 1);
        }
        $sta = $b['seat_angle_deg'] ?? null;
        if (is_numeric($sta) && $sta >= 68 && $sta <= 80) {
            $out['seat_angle_deg'] = round((float) $sta, 1);
        }
        $name = trim((string) ($b['name'] ?? ''));
        if ($name !== '') {
            $out['name'] = mb_substr(strip_tags($name), 0, 80);
        }
        return $out;
    }

    /** Keeps only the known fields, with numbers as numbers, so nothing else is stored. */
    private static function clean(array $r): array
    {
        $num = static fn ($v) => is_numeric($v) ? (float) $v : null;
        $statsOf = static function ($s) use ($num) {
            if (!is_array($s)) {
                return null;
            }
            $out = [];
            foreach (['min', 'max', 'mean', 'median', 'sd', 'n'] as $k) {
                $out[$k] = $num($s[$k] ?? null);
            }
            return $out;
        };
        $angles = [];
        foreach (['knee', 'hip', 'trunk', 'elbow', 'shoulder', 'ankle'] as $j) {
            foreach (['bottom', 'top', 'closed', 'all'] as $phase) {
                if (isset($r['angles'][$j][$phase])) {
                    $angles[$j][$phase] = $statsOf($r['angles'][$j][$phase]);
                }
            }
        }
        $positions = null;
        if (is_array($r['positions'] ?? null)) {
            $positions = [];
            foreach (['saddle_height_mm', 'seat_angle_deg', 'hip_behind_bb_mm', 'hand_reach_mm', 'hand_stack_mm', 'saddle_to_hand_drop_mm', 'mm_per_px'] as $k) {
                $positions[$k] = $num($r['positions'][$k] ?? null);
            }
        }
        $series = [];
        foreach (['knee', 'hip', 'trunk', 'elbow', 'shoulder', 'ankle'] as $j) {
            $v = $r['series'][$j] ?? [];
            $series[$j] = is_array($v) ? array_map($num, array_slice($v, 0, 400)) : [];
        }
        $poses = [];
        foreach (['bottom', 'top'] as $phase) {
            foreach (['hip', 'knee', 'ankle', 'ball', 'shoulder', 'elbow', 'wrist', 'hand', 'head'] as $k) {
                $pt = $r['poses'][$phase][$k] ?? null;
                if (is_array($pt) && count($pt) === 2) {
                    $poses[$phase][$k] = [$num($pt[0]), $num($pt[1])];
                }
            }
        }
        $issues = array_values(array_filter((array) ($r['quality']['issues'] ?? []), 'is_string'));
        return [
            'version' => 1,
            'mode' => ($r['mode'] ?? '') === 'markers' ? 'markers' : 'markerless',
            'marker_joints' => array_values(array_filter((array) ($r['marker_joints'] ?? []), 'is_string')),
            'side' => ($r['side'] ?? '') === 'left' ? 'left' : 'right',
            'frames' => (int) ($r['frames'] ?? 0),
            'strokes' => (int) ($r['strokes'] ?? 0),
            'cadence_rpm' => $num($r['cadence_rpm'] ?? null),
            'crank_mm' => $num($r['crank_mm'] ?? null),
            'angles' => $angles,
            'positions' => $positions,
            'poses' => $poses,
            'series' => $series,
            'quality' => [
                'ok' => ($r['quality']['ok'] ?? false) === true && $issues === [],
                'issues' => $issues,
                'visibility' => $num($r['quality']['visibility'] ?? null),
                'roundness' => $num($r['quality']['roundness'] ?? null),
            ],
        ];
    }
}

<?php

namespace App\Services;

use App\Models\BikeModel;
use App\Models\MyBikeModel;
use App\Repositories\VideoCheckRepository;

/**
 * Everything we know about a bike a rider owns, without asking them to measure it: frame geometry
 * from the catalogue model and size they picked, parts from that model's stock build with their own
 * changes on top, and saddle height and setback from their latest video check when they have not
 * typed those in.
 */
final class OwnBike
{
    /**
     * @return array{bike: BikeModel, catalogue: ?BikeModel, setup: array<string, mixed>, parts: array, sizes: BikeModel[],
     *               name: string, from_video: list<string>, video: ?array}|null
     */
    public static function load(MyBikeModel $mine, int $userId, ?MyBikeService $myBikes = null, ?BikeService $bikes = null): ?array
    {
        $bikes ??= new BikeService();
        $myBikes ??= new MyBikeService();
        $catalogue = $mine->bike_id ? $bikes->findById((int) $mine->bike_id) : null;
        $b = new BikeModel();
        $b->id = 0;
        $b->brand = $catalogue->brand ?? '';
        $b->model = $catalogue->model ?? '';
        $b->category = $catalogue->category ?? 'road';
        $b->frame_size = $catalogue->frame_size ?? '';
        $b->stack_mm = $mine->stack_mm ?: ($catalogue->stack_mm ?? null);
        $b->reach_mm = $mine->reach_mm ?: ($catalogue->reach_mm ?? null);
        $b->head_tube_angle = $mine->head_tube_angle ?: ($catalogue->head_tube_angle ?? null);
        $b->seat_tube_angle = $mine->seat_tube_angle ?: ($catalogue->seat_tube_angle ?? null);
        $parts = $myBikes->partsOf($mine);
        $setup = BikeParts::auditSetup($parts['effective']);
        if ($catalogue === null && $parts['build'] !== null) {
            $b->brand = $parts['build']['brand'];
            $b->model = $parts['build']['model'];
            $b->category = $parts['build']['category'];
            $b->frame_size = $parts['build']['frame_size'];
        }
        $sizes = $catalogue
            ? array_values(array_filter($bikes->getAll(), static fn ($x) => $x->brand === $catalogue->brand && $x->model === $catalogue->model))
            : [];

        // Saddle position from the video when the rider did not type it in.
        $fromVideo = [];
        $video = $mine->id ? (new VideoCheckRepository())->latestForBike($userId, (int) $mine->id) : null;
        $pos = $video['result']['positions'] ?? null;
        if (is_array($pos) && ($video['result']['quality']['ok'] ?? false) === true) {
            if (($setup['saddle_height_mm'] ?? null) === null && isset($pos['saddle_height_mm'])) {
                $setup['saddle_height_mm'] = (int) round((float) $pos['saddle_height_mm']);
                $fromVideo[] = 'saddle_height_mm';
            }
            if (($setup['saddle_setback_mm'] ?? null) === null && isset($pos['hip_behind_bb_mm'])) {
                $setup['saddle_setback_mm'] = (int) (round(((float) $pos['hip_behind_bb_mm'] - 140) / 5) * 5);
                $fromVideo[] = 'saddle_setback_mm';
            }
        }

        $label = trim($b->brand . ' ' . $b->model . ($b->frame_size !== '' ? ', size ' . $b->frame_size : ''));
        $name = trim((string) ($mine->nickname ?? '')) ?: ($label !== '' ? $label : 'My bike');
        return [
            'bike' => $b,
            'catalogue' => $catalogue,
            'setup' => $setup,
            'parts' => $parts,
            'sizes' => $sizes,
            'name' => $name,
            'from_video' => $fromVideo,
            'video' => $video,
        ];
    }

    /** Crank and effective seat angle used to turn knee angles into saddle millimetres. */
    public static function crankAndSeatAngle(array $own, array $rider): array
    {
        $discipline = FitAnalysisService::discipline($own['bike']->category ?? 'road');
        $crank = isset($own['setup']['crank_mm']) && is_numeric($own['setup']['crank_mm'])
            ? (float) $own['setup']['crank_mm'] : FitAnalysisService::crankLength($rider, $discipline);
        $sta = $own['bike']->seat_tube_angle !== null && $own['bike']->seat_tube_angle >= 70 && $own['bike']->seat_tube_angle <= 77
            ? (float) $own['bike']->seat_tube_angle : 73.5;
        return [$crank, $sta];
    }
}

<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Repositories\EventRepository;
use App\Repositories\FeedbackRepository;
use App\Services\BikeService;
use App\Services\RateLimiter;

/** Size feedback from owners and "missing a bike?" requests. Both anonymous. */
class FeedbackApiController extends ApiController
{
    public const ANSWERS = ['fits', 'too_small', 'too_big', 'unsure'];

    /** POST /api/feedback/fit {bike_id, answer, predicted_bike_id?, height_cm?, inseam_cm?} */
    public function fit($vars = []): void
    {
        RateLimiter::hit('feedback', 20, 3600) || $this->jsonError('Too many answers from here. Please try again later.', 429);
        $b = JsonInput::parseBody();
        $bikeId = (int) ($b['bike_id'] ?? 0);
        $answer = (string) ($b['answer'] ?? '');
        if (!in_array($answer, self::ANSWERS, true) || (new BikeService())->findById($bikeId) === null) {
            $this->jsonError('Please pick an answer.', 422);
        }
        $predicted = (int) ($b['predicted_bike_id'] ?? 0);
        $round = static function ($v, int $lo, int $hi): ?int {
            $n = is_numeric($v) ? (int) round((float) $v) : null;
            return $n !== null && $n >= $lo && $n <= $hi ? $n : null;
        };
        (new FeedbackRepository())->addFit(
            $bikeId,
            $answer,
            $predicted > 0 ? $predicted : null,
            $round($b['height_cm'] ?? null, 120, 220),
            $round($b['inseam_cm'] ?? null, 50, 110)
        );
        self::count('fit_feedback');
        $this->jsonResponse(['ok' => true], 201);
    }

    /** POST /api/bike-requests {brand, model, note?} */
    public function bikeRequest($vars = []): void
    {
        RateLimiter::hit('bike_request', 10, 3600) || $this->jsonError('Too many requests from here. Please try again later.', 429);
        $b = JsonInput::parseBody();
        $clean = static fn ($v, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v))), 0, $max);
        $brand = $clean($b['brand'] ?? '', 60);
        $model = $clean($b['model'] ?? '', 100);
        $note = $clean($b['note'] ?? '', 300);
        if ($brand === '' || $model === '') {
            $this->jsonError('Please give the brand and the model.', 422);
        }
        (new FeedbackRepository())->addBikeRequest($brand, $model, $note !== '' ? $note : null);
        self::count('bike_request');
        $this->jsonResponse(['ok' => true], 201);
    }

    /** GET /api/admin/feedback (admin) */
    public function adminList($vars = []): void
    {
        $this->requireAdmin($this->requireAuthUser());
        $repo = new FeedbackRepository();
        $this->jsonResponse(['fit' => $repo->latestFit(), 'requests' => $repo->requestSummary()]);
    }

    private static function count(string $name): void
    {
        try {
            (new EventRepository())->add($name, null, null, null);
        } catch (\Throwable) {
            /* counting is optional */
        }
    }
}

<?php

namespace App\Controllers\Api;

use App\Config;
use App\Repositories\EventRepository;

/**
 * Cookie-free funnel counting. The browser sends an event name and the page; we keep the name, the
 * path, a short source label and, for page views, the referring site's host name. Nothing that
 * identifies a person is stored, so no consent banner is needed for it.
 */
class EventsApiController extends ApiController
{
    /** The funnel, in order, then the other events. */
    public const FUNNEL = ['page_view', 'measurements_entered', 'fit_result', 'shop_click', 'checkout_start', 'purchase'];
    public const OTHER = ['report_made', 'fit_feedback', 'bike_request', 'language_change', 'video_check_start', 'video_check_done'];
    private const KEEP_DAYS = 400;
    private const BOT = '/bot|crawl|spider|slurp|preview|monitor|uptime|headless|lighthouse|curl|wget|python|java\//i';

    /** POST /api/events {name, path, from?, ref?} → 204 */
    public function store($vars = []): void
    {
        $raw = file_get_contents('php://input', false, null, 0, 2048) ?: '';
        $data = json_decode($raw, true);
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (!is_array($data) || $ua === '' || preg_match(self::BOT, $ua)) {
            $this->noContent();
        }
        $name = (string) ($data['name'] ?? '');
        // Purchases are counted by the server when the payment is granted, never from the browser.
        if ($name === 'purchase' || !in_array($name, array_merge(self::FUNNEL, self::OTHER), true)) {
            $this->noContent();
        }
        $path = self::clean((string) ($data['path'] ?? ''), '#^/[A-Za-z0-9/_.,-]*$#', 200);
        // Private pages: one row for all of them, never an id.
        if ($path !== null) {
            $path = preg_replace('#^/(my-bikes|reports)/\d+$#', '/$1/…', $path);
        }
        $source = self::clean((string) ($data['from'] ?? $data['page'] ?? $data['product'] ?? ''), '#^[a-z_-]{1,30}$#', 30);
        $refHost = null;
        if ($name === 'page_view' && !empty($data['ref'])) {
            $host = parse_url((string) $data['ref'], PHP_URL_HOST);
            $own = parse_url(Config::appPublicUrl(), PHP_URL_HOST);
            if (is_string($host) && $host !== '' && $host !== $own) {
                $refHost = substr(preg_replace('/^www\./', '', strtolower($host)), 0, 100);
            }
        }
        try {
            $repo = new EventRepository();
            $repo->add($name, $path, $source, $refHost);
            if (random_int(1, 500) === 1) {
                $repo->prune(self::KEEP_DAYS);
            }
        } catch (\Throwable $e) {
            error_log('Event not stored: ' . $e->getMessage());
        }
        $this->noContent();
    }

    /** GET /api/admin/stats?days=30 (admin) */
    public function stats($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->requireAdmin($user);
        $days = max(1, min(365, (int) ($_GET['days'] ?? 30)));
        $repo = new EventRepository();

        $totals = array_fill_keys(array_merge(self::FUNNEL, self::OTHER), 0);
        $daily = [];
        foreach ($repo->dailyCounts($days) as $r) {
            $totals[$r['name']] = ($totals[$r['name']] ?? 0) + $r['n'];
            $daily[$r['day']][$r['name']] = $r['n'];
        }
        $this->jsonResponse([
            'days' => $days,
            'funnel' => array_map(static fn ($n) => ['name' => $n, 'count' => $totals[$n]], self::FUNNEL),
            'other' => array_map(static fn ($n) => ['name' => $n, 'count' => $totals[$n]], self::OTHER),
            'outbound_clicks' => $repo->outboundClicks($days),
            'daily' => $daily,
            'top_pages' => $repo->top('path', 'page_view', $days),
            'top_referrers' => $repo->top('ref_host', 'page_view', $days),
            'shop_clicks_by_page' => $repo->top('source', 'shop_click', $days),
        ]);
    }

    private static function clean(string $v, string $pattern, int $max): ?string
    {
        $v = substr(trim($v), 0, $max);
        return $v !== '' && preg_match($pattern, $v) ? $v : null;
    }

    private function noContent(): never
    {
        http_response_code(204);
        exit;
    }
}

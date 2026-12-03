<?php

namespace App\Controllers;

use App\Config;
use App\Repositories\EventRepository;
use App\Services\AffiliateService;

/**
 * Sends visitors from a "Check price" button to the shop.
 * GET /go/{offerId}?from=detail&bike=12 counts the click, then redirects (302) to the
 * affiliate link. This is a normal page request, not part of the JSON API.
 */
class OutboundController
{
    private AffiliateService $affiliate;

    public function __construct()
    {
        $this->affiliate = new AffiliateService();
    }

    /** Parts the sizing report can link to. */
    private const PARTS = ['stem', 'bar', 'crank', 'seatpost'];

    /**
     * GET /go/part?part=stem&q=road+stem+90mm  "Shop this part" in the sizing report: counts the click
     * (site_events, name part_click) and redirects to a search at the parts shop in Config::PARTS_SHOP.
     */
    public function part($vars = []): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        $part = in_array($_GET['part'] ?? '', self::PARTS, true) ? (string) $_GET['part'] : null;
        // Only letters, digits and a few separators, so the search text cannot carry anything else.
        $q = trim(preg_replace('/[^A-Za-z0-9 .,\/-]/', '', (string) ($_GET['q'] ?? '')));
        $q = substr($q, 0, 80);
        if ($part === null || $q === '') {
            http_response_code(404);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><meta charset="utf-8"><title>Link not found - Ride Lab</title><p style="font-family:sans-serif">This link does not work. <a href="/">Back to Ride Lab</a>.</p>';
            return;
        }
        $shop = Config::PARTS_SHOP;
        $target = str_replace('{q}', rawurlencode($q), $shop['search_url']);
        $program = Config::AFFILIATE_RETAILERS[$shop['retailer_key']] ?? null;
        if ($program && !empty($program['enabled']) && !empty($program['link_template'])) {
            $target = strtr($program['link_template'], ['{url}' => rawurlencode($target), '{raw_url}' => $target]);
        }
        try {
            (new EventRepository())->add('part_click', null, $part, null);
        } catch (\Throwable $e) {
            error_log('Part click log failed: ' . $e->getMessage());
        }
        header('Location: ' . $target, true, 302);
    }

    public function go($vars = []): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');

        $offer = $this->affiliate->findOffer((int) ($vars['id'] ?? 0));
        $target = $offer ? $this->affiliate->buildOutboundUrl($offer) : '';

        // Only send people to real web addresses, never javascript: or other schemes.
        $scheme = strtolower((string) parse_url($target, PHP_URL_SCHEME));
        if ($offer === null || !in_array($scheme, ['http', 'https'], true)) {
            http_response_code(404);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><meta charset="utf-8"><title>Link not found - Ride Lab</title>'
                . '<p style="font-family:sans-serif">This shop link no longer exists. <a href="/bikes">Back to the bike catalogue</a>.</p>';
            return;
        }

        $bikeId = isset($_GET['bike']) && ctype_digit((string) $_GET['bike']) ? (int) $_GET['bike'] : null;
        $from = isset($_GET['from']) ? (string) $_GET['from'] : null;
        try {
            $this->affiliate->logClick($offer, $bikeId, $from);
        } catch (\Throwable $e) {
            // Never lose the visit because click counting failed.
            error_log('Affiliate click log failed: ' . $e->getMessage());
        }

        header('Location: ' . $target, true, 302);
    }
}

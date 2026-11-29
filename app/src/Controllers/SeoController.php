<?php

namespace App\Controllers;

use App\Config;
use App\Services\BikeService;

/** robots.txt and sitemap.xml, built from the live catalogue so new bikes appear without a deploy. */
class SeoController
{
    private const PAGES = ['/', '/ranking', '/bikes', '/compare', '/tyre-pressure', '/premium', '/body-measurements',
        '/about', '/affiliate-disclosure', '/privacy', '/terms'];

    public function robots($vars = []): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=86400');
        echo "User-agent: *\n"
            . "Disallow: /api/\n"
            . "Disallow: /go/\n"
            . "Disallow: /account\n"
            . "Disallow: /reports/\n"
            . "Disallow: /my-bikes\n"
            . "Disallow: /admin/\n"
            . "\n"
            . 'Sitemap: ' . Config::appPublicUrl() . "/sitemap.xml\n";
        exit;
    }

    public function sitemap($vars = []): void
    {
        $base = Config::appPublicUrl();
        $urls = [];
        foreach (self::PAGES as $p) {
            $urls[] = ['loc' => $base . $p, 'lastmod' => null];
        }
        // One URL per bike model: its first size. The other sizes point to it as their canonical page.
        $seen = [];
        foreach ((new BikeService())->getAll() as $b) {
            $key = $b->brand . '|' . $b->model;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $urls[] = [
                'loc' => $base . '/bikes/' . $b->id . '-' . self::slug($b->brand . ' ' . $b->model . ' ' . $b->frame_size),
                'lastmod' => $b->checked_on ?: null,
            ];
        }

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $out .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>'
                . ($u['lastmod'] ? '<lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1) . '</lastmod>' : '')
                . "</url>\n";
        }
        echo $out . "</urlset>\n";
        exit;
    }

    /** Same rules as slugify() in frontend/src/utils/seo.js. */
    public static function slug(string $text): string
    {
        $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $t = strtolower($t === false ? $text : $t);
        $t = preg_replace('/[^a-z0-9.]+/', '-', $t);
        $t = preg_replace('/\.(?![0-9])|(?<![0-9])\./', '-', $t);
        $t = preg_replace('/-+/', '-', $t);
        return trim($t, '-');
    }
}

<?php

namespace App\Controllers;

use App\Config;
use App\Services\BikeService;

/**
 * robots.txt and sitemap.xml, built from the live catalogue so new bikes appear without a deploy,
 * and server-rendered content for the bike pages: the built index.html with the page's title,
 * description, canonical link, structured data and the geometry table already in it. Search
 * engines and link previews see the content without running JavaScript; the Vue app then
 * mounts over it as usual.
 */
class SeoController
{
    private const PAGES = ['/', '/ranking', '/bikes', '/compare', '/tyre-pressure', '/premium', '/body-measurements',
        '/sample-report', '/size-guide', '/about', '/methodology', '/affiliate-disclosure', '/privacy', '/terms'];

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

    private static function host(?string $url): ?string
    {
        $host = $url ? parse_url($url, PHP_URL_HOST) : null;
        return is_string($host) && $host !== '' ? preg_replace('/^www\./', '', $host) : null;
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

    /** GET /bikes/{id}-{slug}: one bike, all its sizes. */
    public function bikePage($vars = []): void
    {
        $service = new BikeService();
        $bike = $service->findById((int) ($vars['id'] ?? 0));
        if ($bike === null) {
            $this->sendIndex([
                'title' => 'Page not found | Ride Lab',
                'description' => '',
                'canonical' => null,
                'robots' => 'noindex, nofollow',
                'body' => '',
                'jsonld' => null,
            ], 404);
        }
        $sizes = $service->findAllByBrandAndModel($bike->brand, $bike->model);
        if ($sizes === []) {
            $sizes = [$bike];
        }
        $first = $sizes[0];
        $base = Config::appPublicUrl();
        $canonical = $base . '/bikes/' . $first->id . '-' . self::slug($first->brand . ' ' . $first->model . ' ' . $first->frame_size);
        $name = $bike->brand . ' ' . $bike->model;
        $labels = array_values(array_filter(array_map(static fn ($b) => (string) $b->frame_size, $sizes)));
        $title = $name . ' geometry' . ($bike->frame_size ? ', size ' . $bike->frame_size : '') . ' | Ride Lab';
        $description = $name . ($bike->year ? ' (' . $bike->year . ')' : '') . ' geometry: stack, reach and angles'
            . (count($labels) > 1 ? ' for sizes ' . implode(', ', $labels) : '') . '. Check which size fits you.';

        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cell = static fn ($v, string $unit = '') => $v === null || $v === '' ? '<td>–</td>' : '<td>' . $e($v) . $unit . '</td>';
        $rows = '';
        foreach ($sizes as $s) {
            $rows .= '<tr><th scope="row"><a href="/bikes/' . (int) $s->id . '-' . $e(self::slug($s->brand . ' ' . $s->model . ' ' . $s->frame_size)) . '">'
                . $e($s->frame_size) . '</a></th>'
                . $cell($s->stack_mm, ' mm') . $cell($s->reach_mm, ' mm') . $cell($s->head_tube_angle, '°')
                . $cell($s->seat_tube_angle, '°') . $cell($s->chainstay_length_mm, ' mm') . $cell($s->wheelbase_mm, ' mm') . '</tr>';
        }
        $body = '<main class="container py-4"><h1>' . $e($name) . ' geometry</h1>'
            . '<p>' . $e(ucfirst((string) $bike->category)) . ' bike' . ($bike->year ? ', ' . (int) $bike->year : '')
            . '. Geometry source: ' . $e(self::host($bike->source_url) ?? 'the manufacturer')
            . ($bike->checked_on ? ', checked on ' . $e($bike->checked_on) : '') . '.</p>'
            . '<table><thead><tr><th>Size</th><th>Stack</th><th>Reach</th><th>Head angle</th><th>Seat angle</th>'
            . '<th>Chainstay</th><th>Wheelbase</th></tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<p><a href="/ranking">Find the size that fits you</a> · <a href="/bikes">All bikes</a></p></main>';

        $jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
            'brand' => ['@type' => 'Brand', 'name' => $bike->brand],
            'category' => ucfirst((string) $bike->category) . ' bike',
            'description' => $description,
            'url' => $canonical,
        ];
        if ($bike->image_url) {
            $jsonld['image'] = str_starts_with($bike->image_url, 'http') ? $bike->image_url : $base . $bike->image_url;
        }
        if (count($labels) > 0) {
            $jsonld['size'] = $labels;
        }

        $this->sendIndex([
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => 'index, follow',
            'body' => $body,
            'jsonld' => $jsonld,
        ]);
    }

    /** GET /bikes: the catalogue, as plain links to every model. */
    public function bikeList($vars = []): void
    {
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $seen = [];
        $items = '';
        foreach ((new BikeService())->getAll() as $b) {
            $key = $b->brand . '|' . $b->model;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $items .= '<li><a href="/bikes/' . (int) $b->id . '-' . $e(self::slug($b->brand . ' ' . $b->model . ' ' . $b->frame_size)) . '">'
                . $e($b->brand . ' ' . $b->model) . '</a> (' . $e($b->category) . ')</li>';
        }
        $description = 'Stack, reach and angles for every size of 20 popular road, gravel and mountain bikes, copied from the manufacturers.';
        $this->sendIndex([
            'title' => 'Bike geometry catalogue | Ride Lab',
            'description' => $description,
            'canonical' => Config::appPublicUrl() . '/bikes',
            'robots' => 'index, follow',
            'body' => '<main class="container py-4"><h1>Bike geometry catalogue</h1><p>' . $e($description) . '</p><ul>' . $items . '</ul></main>',
            'jsonld' => null,
        ]);
    }

    /**
     * Sends the built index.html with this page's head tags and content. Falls back to the plain
     * file (or a minimal page) when the build is missing, so the app still loads.
     *
     * @param array{title: string, description: string, canonical: ?string, robots: string, body: string, jsonld: ?array} $page
     */
    private function sendIndex(array $page, int $status = 200): void
    {
        $html = @file_get_contents(Config::spaIndexFile());
        if ($html === false) {
            $html = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8" /><title></title></head><body><div id="app"></div></body></html>';
        }
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $html = preg_replace('#<title>.*?</title>#s', '<title>' . $e($page['title']) . '</title>', $html, 1);
        // Drop the default description; the page's own goes in below.
        $html = preg_replace('#<meta\s+name="description"[^>]*>#s', '', $html, 1);
        $head = '<meta name="robots" content="' . $e($page['robots']) . '" />';
        if ($page['description'] !== '') {
            $head .= '<meta name="description" content="' . $e($page['description']) . '" />'
                . '<meta property="og:description" content="' . $e($page['description']) . '" />';
        }
        $head .= '<meta property="og:title" content="' . $e($page['title']) . '" /><meta property="og:type" content="website" />';
        if ($page['canonical']) {
            $head .= '<link rel="canonical" href="' . $e($page['canonical']) . '" />'
                . '<meta property="og:url" content="' . $e($page['canonical']) . '" />';
        }
        if ($page['jsonld']) {
            // JSON_HEX_TAG keeps "</script>" in a value from closing the tag.
            $head .= '<script type="application/ld+json">'
                . json_encode($page['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
                . '</script>';
        }
        $html = str_replace('</head>', $head . "\n  </head>", $html);
        $html = str_replace('<div id="app"></div>', '<div id="app">' . $page['body'] . '</div>', $html);

        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache');
        echo $html;
        exit;
    }
}

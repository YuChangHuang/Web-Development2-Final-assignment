<?php

namespace App\Controllers;

use App\Config;
use App\Services\BikeService;
use App\Services\FitAnalysisService;
use App\Services\SizeGuideService;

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
        '/sample-report', '/size-guide', '/video-check', '/about', '/methodology', '/affiliate-disclosure', '/privacy', '/terms'];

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

        $guides = new SizeGuideService();
        foreach ($guides->models() as $m) {
            $urls[] = ['loc' => $base . '/size-guide/' . $m['slug'], 'lastmod' => $m['sizes'][0]->checked_on ?: null];
        }
        foreach ($guides->allPairs() as $pair) {
            $urls[] = ['loc' => $base . '/compare/' . $pair, 'lastmod' => null];
        }

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $u) {
            $out .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>'
                . ($u['lastmod'] ? '<lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1) . '</lastmod>' : '')
                . self::hreflangLinks($u['loc'])
                . "</url>\n";
        }
        echo $out . "</urlset>\n";
        exit;
    }

    /** Alternate language URLs for one canonical page. HTML <link> tags, or sitemap xhtml:link. */
    private static function hreflangLinks(string $loc, bool $html = false): string
    {
        $locales = [
            'en' => 'en', 'zh' => 'zh-Hans', 'es' => 'es', 'de' => 'de',
            'fr' => 'fr', 'nl' => 'nl', 'it' => 'it', 'ja' => 'ja',
        ];
        $tag = $html ? 'link' : 'xhtml:link';
        $flags = $html ? ENT_QUOTES | ENT_HTML5 : ENT_XML1;
        $out = '';
        foreach ($locales as $code => $lang) {
            $href = $code === 'en' ? $loc : $loc . (str_contains($loc, '?') ? '&' : '?') . 'lang=' . $code;
            $out .= '<' . $tag . ' rel="alternate" hreflang="' . $lang . '" href="'
                . htmlspecialchars($href, $flags, 'UTF-8') . '"' . ($html ? ' />' : '/>');
        }
        $out .= '<' . $tag . ' rel="alternate" hreflang="x-default" href="'
            . htmlspecialchars($loc, $flags, 'UTF-8') . '"' . ($html ? ' />' : '/>');
        return $out;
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

    private const VERDICT_TEXT = [
        FitAnalysisService::VERDICT_RECOMMENDED => 'Good fit',
        FitAnalysisService::VERDICT_ADJUST => 'Fits with changes',
        FitAnalysisService::VERDICT_NOT_RECOMMENDED => 'Poor fit',
        FitAnalysisService::VERDICT_UNKNOWN => 'No data',
    ];

    /** Breadcrumb structured data: list of [name, path]. */
    private static function breadcrumbs(array $items): array
    {
        $base = Config::appPublicUrl();
        $list = [];
        foreach (array_values($items) as $i => [$name, $path]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $base . $path];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    /** GET /size-guide: every model's size guide. */
    public function sizeGuideList($vars = []): void
    {
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $items = '';
        foreach ((new SizeGuideService())->models() as $m) {
            $items .= '<li><a href="/size-guide/' . $e($m['slug']) . '">' . $e($m['brand'] . ' ' . $m['model']) . ' size guide</a> ('
                . $e($m['category']) . ')</li>';
        }
        $description = 'Which frame size do you need? Size charts by rider height for popular road, gravel and mountain bikes, worked out from the brands\' own geometry.';
        $this->sendIndex([
            'title' => 'Bike size guides by height | Ride Lab',
            'description' => $description,
            'canonical' => Config::appPublicUrl() . '/size-guide',
            'robots' => 'index, follow',
            'body' => '<main class="container py-4"><h1>Bike size guides</h1><p>' . $e($description) . '</p><ul>' . $items . '</ul></main>',
            'jsonld' => self::breadcrumbs([['Home', '/'], ['Size guides', '/size-guide']]),
        ]);
    }

    /** GET /size-guide/{slug}: which size of one model for which height. */
    public function sizeGuidePage($vars = []): void
    {
        $g = (new SizeGuideService())->guide((string) ($vars['slug'] ?? ''));
        if ($g === null) {
            $this->notFound();
        }
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $base = Config::appPublicUrl();
        $name = $g['name'];

        $heightRows = '';
        foreach ($g['heights'] as $r) {
            $heightRows .= '<tr><th scope="row">' . (int) $r['height_cm'] . ' cm</th><td>' . $e($r['size'] ?? '–')
                . ($r['alternative'] ? ' or ' . $e($r['alternative']) : '') . '</td><td>' . $e(self::VERDICT_TEXT[$r['verdict']] ?? '') . '</td></tr>';
        }
        $sizeRows = '';
        $ranges = [];
        foreach ($g['sizes'] as $s) {
            $range = $s['height_from_cm'] ? $s['height_from_cm'] . '–' . $s['height_to_cm'] . ' cm' : '–';
            if ($s['height_from_cm']) {
                $ranges[] = $s['frame_size'] . ' ' . $range;
            }
            $sizeRows .= '<tr><th scope="row">' . $e($s['frame_size']) . '</th><td>' . $e($range) . '</td><td>'
                . $e($s['stack_mm'] ?? '–') . '</td><td>' . $e($s['reach_mm'] ?? '–') . '</td></tr>';
        }
        $faqHtml = '';
        foreach ($g['faq'] as $f) {
            $faqHtml .= '<h3>' . $e($f['q']) . '</h3><p>' . $e($f['a']) . '</p>';
        }
        $compare = '';
        foreach ($g['compare_with'] as $c) {
            $compare .= '<li><a href="/compare/' . $e($c['pair']) . '">' . $e($name . ' vs ' . $c['name']) . '</a></li>';
        }

        $description = $name . ' size chart by height' . ($ranges ? ': ' . implode(', ', array_slice($ranges, 0, 4)) : '')
            . '. Worked out from the brand\'s geometry. Check your exact size free.';
        $body = '<main class="container py-4"><h1>' . $e($name) . ' size guide</h1>'
            . '<p>Which size ' . $e($name) . ' do you need? The table shows the best size by rider height, worked out from '
            . $e($g['brand']) . '\'s published geometry. Assumes: ' . $e($g['assumptions']) . '</p>'
            . '<h2>Size by height</h2><table><thead><tr><th>Height</th><th>Size</th><th>Fit</th></tr></thead><tbody>' . $heightRows . '</tbody></table>'
            . '<h2>Sizes and geometry</h2><table><thead><tr><th>Size</th><th>Rider height</th><th>Stack (mm)</th><th>Reach (mm)</th></tr></thead><tbody>'
            . $sizeRows . '</tbody></table>'
            . '<p><a href="/ranking">Find your exact size with your own measurements</a> · <a href="' . $e($g['bike_path']) . '">Full ' . $e($name) . ' geometry</a></p>'
            . '<h2>Questions</h2>' . $faqHtml
            . ($compare ? '<h2>Compare the ' . $e($name) . '</h2><ul>' . $compare . '</ul>' : '')
            . '</main>';

        $faqLd = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn ($f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $g['faq']),
        ];
        $this->sendIndex([
            'title' => $name . ' size guide: which size for your height? | Ride Lab',
            'description' => $description,
            'canonical' => $base . '/size-guide/' . $g['slug'],
            'robots' => 'index, follow',
            'body' => $body,
            'jsonld' => [$faqLd, self::breadcrumbs([['Home', '/'], ['Size guides', '/size-guide'], [$name, '/size-guide/' . $g['slug']]])],
            'image' => $g['image_url'],
        ]);
    }

    /** GET /compare/{a}-vs-{b}: geometry and sizing of two models side by side. */
    public function comparePage($vars = []): void
    {
        $c = (new SizeGuideService())->comparison((string) ($vars['pair'] ?? ''));
        if ($c === null) {
            $this->notFound();
        }
        if (isset($c['redirect'])) {
            header('Location: /compare/' . $c['redirect'], true, 301);
            exit;
        }
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $a = $c['a']['name'];
        $b = $c['b']['name'];
        $rows = '';
        foreach ($c['heights'] as $r) {
            $rows .= '<tr><th scope="row">' . (int) $r['height_cm'] . ' cm</th><td>' . $e($r['a']['size'] ?? '–') . '</td><td>'
                . $e($r['b']['size'] ?? '–') . '</td></tr>';
        }
        $geo = static function (array $side) use ($e): string {
            $out = '';
            foreach ($side['sizes'] as $s) {
                $out .= '<tr><th scope="row">' . $e($s['frame_size']) . '</th><td>' . $e($s['stack_mm'] ?? '–') . '</td><td>'
                    . $e($s['reach_mm'] ?? '–') . '</td><td>' . $e($s['head_tube_angle'] ?? '–') . '</td><td>' . $e($s['seat_tube_angle'] ?? '–') . '</td></tr>';
            }
            return '<h3>' . $e($side['name']) . '</h3><table><thead><tr><th>Size</th><th>Stack</th><th>Reach</th><th>Head angle</th><th>Seat angle</th></tr></thead><tbody>'
                . $out . '</tbody></table>';
        };
        $summary = implode(' ', $c['summary']);
        $body = '<main class="container py-4"><h1>' . $e($a) . ' vs ' . $e($b) . ' geometry</h1>'
            . '<p>' . $e($summary) . '</p>'
            . '<h2>Which size of each, by height</h2><table><thead><tr><th>Height</th><th>' . $e($a) . '</th><th>' . $e($b)
            . '</th></tr></thead><tbody>' . $rows . '</tbody></table><p>Assumes: ' . $e($c['assumptions']) . '</p>'
            . '<h2>Geometry</h2>' . $geo($c['a']) . $geo($c['b'])
            . '<p><a href="/compare?ids=' . (int) $c['compare_ids'][0] . ',' . (int) $c['compare_ids'][1] . '">Compare how both fit you</a> · '
            . '<a href="/size-guide/' . $e($c['a']['slug']) . '">' . $e($a) . ' size guide</a> · <a href="/size-guide/' . $e($c['b']['slug']) . '">'
            . $e($b) . ' size guide</a></p></main>';

        $this->sendIndex([
            'title' => $a . ' vs ' . $b . ': geometry and sizing compared | Ride Lab',
            'description' => mb_substr($a . ' vs ' . $b . ' geometry: stack, reach and which size of each fits your height. ' . $summary, 0, 300),
            'canonical' => Config::appPublicUrl() . '/compare/' . $c['pair'],
            'robots' => 'index, follow',
            'body' => $body,
            'jsonld' => self::breadcrumbs([['Home', '/'], ['Compare', '/compare'], [$a . ' vs ' . $b, '/compare/' . $c['pair']]]),
            'image' => $c['a']['image_url'],
        ]);
    }

    private function notFound(): never
    {
        $this->sendIndex([
            'title' => 'Page not found | Ride Lab',
            'description' => '',
            'canonical' => null,
            'robots' => 'noindex, nofollow',
            'body' => '',
            'jsonld' => null,
        ], 404);
        exit;
    }

    /** Head tags for the app's own pages, so link previews and crawlers see them without JavaScript. Same text as router/index.js. */
    private const STATIC_META = [
        '/' => ['Ride Lab: find the bike size that fits you', 'Find the bike size that fits you. Enter your height and inseam and see the best size of every road, gravel and mountain bike in the catalogue, from the brand\'s own geometry. Free.'],
        '/ranking' => ['Find my bike size', 'Which size of each bike fits you? Enter your height and inseam and get the best size of every road, gravel and mountain bike in the catalogue, with the reasons.'],
        '/compare' => ['Compare bike geometry', 'Put two or three bikes side by side: stack, reach, angles, a frame overlay, and how each one fits you.'],
        '/tyre-pressure' => ['Tyre pressure calculator', 'Front and rear tyre pressure for road, gravel and mountain bikes, from your weight, tyre and rim width, and the surface. Free.'],
        '/premium' => ['Personal sizing report', 'A part-by-part check of the bike you ride: what to keep, adjust or replace, from saddle height to stem, bar width and cranks. One report or a 6-month pass.'],
        '/sample-report' => ['Sample sizing report', 'A full Ride Lab sizing report for an example rider on their own bike: frame size, saddle height and setback, stem, bar width and crank length, each with keep, adjust or replace and why.'],
        '/methodology' => ['The Ride Lab method: how we work out your bike size', 'Knee-angle saddle height, reach and drop from a 2021 study of 50 cyclists, and the frame check behind every Ride Lab size, with formulas, a live model and the research.'],
        '/body-measurements' => ['My measurements', 'How to measure your height, inseam, sternum height, arm and thigh length for bike sizing, with drawings for each, and save them.'],
        '/video-check' => ['Video bike fit check', 'Film yourself pedalling from the side: your browser measures knee, hip, back and arm angles and your saddle height, and we tell you what to change. The video never leaves your device.'],
        '/video-check/markers' => ['Printable markers for the video fit check', 'Print, cut out and stick these markers on your joints for a more precise video bike fit check.'],
        '/about' => ['About', 'Who makes Ride Lab, where the geometry comes from, and how the site earns money.'],
        '/affiliate-disclosure' => ['Affiliate disclosure', 'How Ride Lab earns money from shop links, and why that never changes which size we recommend.'],
        '/privacy' => ['Privacy policy', 'What Ride Lab stores about you, why, and how to export or delete it.'],
        '/terms' => ['Terms of use', 'The terms for using Ride Lab and buying a sizing report.'],
    ];

    /** GET on one of the app's own pages: the built index.html with that page's head tags. */
    public function staticPage($vars = []): void
    {
        $path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
        [$title, $description] = self::STATIC_META[$path] ?? self::STATIC_META['/'];
        $base = Config::appPublicUrl();
        $jsonld = null;
        if ($path === '/') {
            $jsonld = [[
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'Ride Lab',
                'url' => $base . '/',
                'description' => $description,
            ], [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => 'Ride Lab',
                'url' => $base . '/',
                'logo' => $base . '/og-image.jpg',
            ]];
        }
        $this->sendIndex([
            'title' => $path === '/' ? $title : $title . ' | Ride Lab',
            'description' => $description,
            'canonical' => $base . ($path === '/' ? '/' : $path),
            'robots' => 'index, follow',
            'body' => '',
            'jsonld' => $jsonld,
        ]);
    }

    /** Login, account and other private app pages: the app as it is, kept out of search results. */
    public function privatePage($vars = []): void
    {
        $this->sendIndex([
            'title' => 'Ride Lab',
            'description' => '',
            'canonical' => null,
            'robots' => 'noindex, nofollow',
            'body' => '',
            'jsonld' => null,
        ]);
    }

    /** Any other GET that is not a file: the app, with a 404 status so search engines skip it. */
    public function notFoundPage($vars = []): void
    {
        $this->notFound();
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
        $description = 'Stack, reach and angles for every size in the catalogue, copied from the manufacturers.';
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
     * @param array{title: string, description: string, canonical: ?string, robots: string, body: string, jsonld: ?array, image?: ?string} $page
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
                . '<meta property="og:url" content="' . $e($page['canonical']) . '" />'
                . self::hreflangLinks($page['canonical'], true);
        }
        $head .= '<meta property="og:locale" content="en_US" />';
        foreach (['zh_CN', 'es_ES', 'de_DE', 'fr_FR', 'nl_NL', 'it_IT', 'ja_JP'] as $ogLocale) {
            $head .= '<meta property="og:locale:alternate" content="' . $ogLocale . '" />';
        }
        $image = $page['image'] ?? null;
        $image = $image ? (str_starts_with($image, 'http') ? $image : Config::appPublicUrl() . $image) : Config::appPublicUrl() . '/og-image.jpg';
        $head .= '<meta property="og:image" content="' . $e($image) . '" /><meta name="twitter:card" content="summary_large_image" />';
        if ($page['jsonld']) {
            // One object or a list of them. JSON_HEX_TAG keeps "</script>" in a value from closing the tag.
            foreach (array_is_list($page['jsonld']) ? $page['jsonld'] : [$page['jsonld']] as $ld) {
                $head .= '<script type="application/ld+json">'
                    . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
                    . '</script>';
            }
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

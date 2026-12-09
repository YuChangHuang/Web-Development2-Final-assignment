<?php

require __DIR__ . '/../vendor/autoload.php';

\App\Framework\EnvBootstrap::load();

use App\Framework\Cors;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

Cors::handlePreflight();

$dispatcher = simpleDispatcher(function (RouteCollector $r) {
    $r->addRoute('POST', '/api/events', ['App\Controllers\Api\EventsApiController', 'store']);
    $r->addRoute('POST', '/api/feedback/fit', ['App\Controllers\Api\FeedbackApiController', 'fit']);
    $r->addRoute('POST', '/api/bike-requests', ['App\Controllers\Api\FeedbackApiController', 'bikeRequest']);
    $r->addRoute('GET', '/api/admin/feedback', ['App\Controllers\Api\FeedbackApiController', 'adminList']);
    $r->addRoute('GET', '/api/admin/stats', ['App\Controllers\Api\EventsApiController', 'stats']);
    $r->addRoute('GET', '/api/health', ['App\Controllers\HealthController', 'check']);
    foreach (['/', '/ranking', '/compare', '/tyre-pressure', '/premium', '/sample-report', '/methodology',
        '/body-measurements', '/video-check', '/video-check/markers', '/about', '/affiliate-disclosure', '/privacy', '/terms'] as $page) {
        $r->addRoute('GET', $page, ['App\Controllers\SeoController', 'staticPage']);
    }
    foreach (['/login', '/register', '/forgot-password', '/reset-password', '/account', '/my-bikes', '/my-bikes/{id:\d+}', '/reports/{id:\d+}', '/admin/bikes', '/admin/stats'] as $page) {
        $r->addRoute('GET', $page, ['App\Controllers\SeoController', 'privatePage']);
    }
    $r->addRoute('GET', '/robots.txt', ['App\Controllers\SeoController', 'robots']);
    $r->addRoute('GET', '/sitemap.xml', ['App\Controllers\SeoController', 'sitemap']);
    // Bike pages are rendered with their content for search engines; the Vue app takes over in the browser.
    $r->addRoute('GET', '/bikes', ['App\Controllers\SeoController', 'bikeList']);
    $r->addRoute('GET', '/size-guide', ['App\Controllers\SeoController', 'sizeGuideList']);
    $r->addRoute('GET', '/size-guide/{slug:[a-z0-9.-]+}', ['App\Controllers\SeoController', 'sizeGuidePage']);
    $r->addRoute('GET', '/compare/{pair:[a-z0-9.-]+-vs-[a-z0-9.-]+}', ['App\Controllers\SeoController', 'comparePage']);
    $r->addRoute('GET', '/api/size-guides', ['App\Controllers\Api\SizeGuideApiController', 'index']);
    $r->addRoute('GET', '/api/size-guides/{slug:[a-z0-9.-]+}', ['App\Controllers\Api\SizeGuideApiController', 'show']);
    $r->addRoute('GET', '/api/model-compare/{pair:[a-z0-9.-]+}', ['App\Controllers\Api\SizeGuideApiController', 'compare']);
    $r->addRoute('GET', '/bikes/{id:\d+}{slug:(?:-[^/]*)?}', ['App\Controllers\SeoController', 'bikePage']);
    $r->addRoute('POST', '/api/auth/register', ['App\Controllers\Api\AuthApiController', 'register']);
    $r->addRoute('POST', '/api/auth/login', ['App\Controllers\Api\AuthApiController', 'login']);
    $r->addRoute('POST', '/api/auth/forgot', ['App\Controllers\Api\AuthApiController', 'forgot']);
    $r->addRoute('POST', '/api/auth/reset', ['App\Controllers\Api\AuthApiController', 'reset']);
    $r->addRoute('GET', '/api/auth/me', ['App\Controllers\Api\AuthApiController', 'me']);
    $r->addRoute('POST', '/api/auth/logout', ['App\Controllers\Api\AuthApiController', 'logout']);
    $r->addRoute('GET', '/api/account/export', ['App\Controllers\Api\AccountApiController', 'export']);
    $r->addRoute('DELETE', '/api/account', ['App\Controllers\Api\AccountApiController', 'destroy']);

    $r->addRoute('GET', '/api/bikes', ['App\Controllers\Api\BikesApiController', 'index']);
    $r->addRoute('GET', '/api/bikes/lookup', ['App\Controllers\Api\BikesApiController', 'lookup']);
    $r->addRoute('GET', '/api/bikes/facets', ['App\Controllers\Api\BikesApiController', 'facets']);
    $r->addRoute('GET', '/api/bikes/{id}', ['App\Controllers\Api\BikesApiController', 'show']);
    $r->addRoute('POST', '/api/bikes', ['App\Controllers\Api\BikesApiController', 'store']);
    $r->addRoute('PUT', '/api/bikes/{id}', ['App\Controllers\Api\BikesApiController', 'update']);
    $r->addRoute('DELETE', '/api/bikes/{id}', ['App\Controllers\Api\BikesApiController', 'destroy']);

    $r->addRoute('GET', '/api/body-measurements/me', ['App\Controllers\Api\BodyMeasurementsApiController', 'me']);
    $r->addRoute('POST', '/api/body-measurements', ['App\Controllers\Api\BodyMeasurementsApiController', 'store']);
    $r->addRoute('PUT', '/api/body-measurements/me', ['App\Controllers\Api\BodyMeasurementsApiController', 'updateMe']);
    $r->addRoute('PUT', '/api/body-measurements/{id}', ['App\Controllers\Api\BodyMeasurementsApiController', 'updateById']);
    $r->addRoute('DELETE', '/api/body-measurements/me', ['App\Controllers\Api\BodyMeasurementsApiController', 'deleteMe']);
    $r->addRoute('DELETE', '/api/body-measurements/{id}', ['App\Controllers\Api\BodyMeasurementsApiController', 'destroy']);

    $r->addRoute('GET', '/api/bike-builds', ['App\Controllers\Api\BikeBuildsApiController', 'index']);
    $r->addRoute('GET', '/api/my-bikes', ['App\Controllers\Api\MyBikesApiController', 'index']);
    $r->addRoute('GET', '/api/my-bikes/{id}', ['App\Controllers\Api\MyBikesApiController', 'show']);
    $r->addRoute('POST', '/api/my-bikes', ['App\Controllers\Api\MyBikesApiController', 'store']);
    $r->addRoute('POST', '/api/my-bikes/{id}/image', ['App\Controllers\Api\MyBikesApiController', 'uploadImage']);
    $r->addRoute('PUT', '/api/my-bikes/{id}', ['App\Controllers\Api\MyBikesApiController', 'update']);
    $r->addRoute('DELETE', '/api/my-bikes/{id}', ['App\Controllers\Api\MyBikesApiController', 'destroy']);

    $r->addRoute('GET', '/api/compare', ['App\Controllers\Api\CompareApiController', 'compare']);
    $r->addRoute('GET', '/api/ranking', ['App\Controllers\Api\RankingApiController', 'ranking']);
    $r->addRoute('POST', '/api/ranking', ['App\Controllers\Api\RankingApiController', 'ranking']);
    $r->addRoute('GET', '/api/fit/bike/{id:\d+}', ['App\Controllers\Api\RankingApiController', 'bikeFit']);
    $r->addRoute('POST', '/api/fit/bike/{id:\d+}', ['App\Controllers\Api\RankingApiController', 'bikeFit']);

    $r->addRoute('GET', '/api/tyre-pressure/calculate', ['App\Controllers\Api\TyrePressureApiController', 'calculate']);
    $r->addRoute('POST', '/api/tyre-pressure/calculate', ['App\Controllers\Api\TyrePressureApiController', 'calculate']);

    $r->addRoute('POST', '/api/premium/checkout-session', ['App\Controllers\Api\PremiumApiController', 'checkoutSession']);
    $r->addRoute('GET', '/api/premium/status', ['App\Controllers\Api\PremiumApiController', 'status']);
    $r->addRoute('POST', '/api/premium/verify-session', ['App\Controllers\Api\PremiumApiController', 'verifySession']);
    $r->addRoute('POST', '/api/stripe/webhook', ['App\Controllers\Api\PremiumApiController', 'webhook']);
    $r->addRoute('POST', '/api/video-checks', ['App\Controllers\Api\VideoChecksApiController', 'store']);
    $r->addRoute('GET', '/api/video-checks', ['App\Controllers\Api\VideoChecksApiController', 'index']);
    $r->addRoute('GET', '/api/video-checks/setup', ['App\Controllers\Api\VideoChecksApiController', 'setup']);
    $r->addRoute('GET', '/api/video-checks/{id:\d+}', ['App\Controllers\Api\VideoChecksApiController', 'show']);
    $r->addRoute('DELETE', '/api/video-checks/{id:\d+}', ['App\Controllers\Api\VideoChecksApiController', 'destroy']);
    $r->addRoute('GET', '/api/reports', ['App\Controllers\Api\ReportApiController', 'index']);
    $r->addRoute('POST', '/api/reports', ['App\Controllers\Api\ReportApiController', 'create']);
    $r->addRoute('GET', '/api/reports/sample', ['App\Controllers\Api\ReportApiController', 'sample']);
    $r->addRoute('GET', '/api/reports/{id:\d+}', ['App\Controllers\Api\ReportApiController', 'show']);

    // Affiliate "Check price" redirect (a normal link, not JSON)
    $r->addRoute('GET', '/go/{id:\d+}', ['App\Controllers\OutboundController', 'go']);
    $r->addRoute('GET', '/go/part', ['App\Controllers\OutboundController', 'part']);
});

$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

switch ($routeInfo[0]) {
    case FastRoute\Dispatcher::NOT_FOUND:
        // A page address that matches nothing (e.g. /size-guide/unknown): the app with a 404 status.
        if ($httpMethod === 'GET' && !str_starts_with($uri, '/api/')) {
            (new \App\Controllers\SeoController())->notFoundPage();
        }
        http_response_code(404);
        header('Content-Type: application/json');
        Cors::sendHeaders();
        echo json_encode(['error' => 'Not Found']);
        break;
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        http_response_code(405);
        header('Content-Type: application/json');
        Cors::sendHeaders();
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
    case FastRoute\Dispatcher::FOUND:
        $class = $routeInfo[1][0];
        $method = $routeInfo[1][1];
        $vars = $routeInfo[2];
        try {
            $controller = new $class();
            $controller->$method($vars);
        } catch (\Throwable $e) {
            // Log the details, show visitors nothing internal.
            error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json');
            }
            echo json_encode(['error' => 'Something went wrong. Please try again later.']);
        }
        break;
}

<?php

/**
 * This is the central route handler of the application.
 * It uses FastRoute to map URLs to controller methods.
 * 
 * See the documentation for FastRoute for more information: https://github.com/nikic/FastRoute
 */

require __DIR__ . '/../vendor/autoload.php';

use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;
use App\Framework\Session;

// Start session
Session::start();

/**
 * Define the routes for the application.
 */
$dispatcher = simpleDispatcher(function (RouteCollector $r) {
    // Home
    $r->addRoute('GET', '/', ['App\Controllers\HomeController', 'home']);
    
    // Auth routes
    $r->addRoute('GET', '/login', ['App\Controllers\AuthController', 'login']);
    $r->addRoute('POST', '/login', ['App\Controllers\AuthController', 'login']);
    $r->addRoute('GET', '/register', ['App\Controllers\AuthController', 'register']);
    $r->addRoute('POST', '/register', ['App\Controllers\AuthController', 'register']);
    $r->addRoute('GET', '/logout', ['App\Controllers\AuthController', 'logout']);
    
    // Body measurements routes
    $r->addRoute('GET', '/body-measurements', ['App\Controllers\BodyMeasurementController', 'index']);
    $r->addRoute('GET', '/body-measurements/create', ['App\Controllers\BodyMeasurementController', 'create']);
    $r->addRoute('POST', '/body-measurements/create', ['App\Controllers\BodyMeasurementController', 'create']);
    $r->addRoute('POST', '/body-measurements/delete', ['App\Controllers\BodyMeasurementController', 'delete']);
    
    // My bikes routes
    $r->addRoute('GET', '/my-bikes', ['App\Controllers\MyBikeController', 'index']);
    $r->addRoute('GET', '/my-bikes/create', ['App\Controllers\MyBikeController', 'create']);
    $r->addRoute('POST', '/my-bikes/create', ['App\Controllers\MyBikeController', 'create']);
    $r->addRoute('GET', '/my-bikes/{id}/update', ['App\Controllers\MyBikeController', 'update']);
    $r->addRoute('POST', '/my-bikes/{id}/update', ['App\Controllers\MyBikeController', 'update']);
    $r->addRoute('POST', '/my-bikes/{id}/delete', ['App\Controllers\MyBikeController', 'delete']);
    
    // Feature pages
    $r->addRoute('GET', '/compare', ['App\Controllers\CompareController', 'index']);
    $r->addRoute('GET', '/ranking', ['App\Controllers\RankingController', 'index']);
    $r->addRoute('GET', '/tyre-pressure', ['App\Controllers\TyrePressureController', 'index']);
    
    // API routes
    $r->addRoute('GET', '/api/bikes', ['App\Controllers\Api\BikeApiController', 'getAll']);
    $r->addRoute('GET', '/api/compare', ['App\Controllers\Api\CompareApiController', 'compare']);
    $r->addRoute('GET', '/api/ranking', ['App\Controllers\Api\RankingApiController', 'ranking']);
    $r->addRoute('GET', '/api/tyre-pressure', ['App\Controllers\Api\TyrePressureApiController', 'calculate']);
});


/**
 * Get the request method and URI from the server variables and invoke the dispatcher.
 */
$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?');
$routeInfo = $dispatcher->dispatch($httpMethod, $uri);
/**
 * Switch on the dispatcher result and call the appropriate controller method if found.
 */
switch ($routeInfo[0]) {
    // Handle not found routes
    case FastRoute\Dispatcher::NOT_FOUND:
        http_response_code(404);
        echo 'Not Found';
        break;
    // Handle routes that were invoked with the wrong HTTP method
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        http_response_code(405);
        echo 'Method Not Allowed';
        break;
    // Handle found routes
    case FastRoute\Dispatcher::FOUND:
        /**
         * $routeInfo contains the data about the matched route.
         * 
         * $routeInfo[1] is the whatever we define as the third argument the `$r->addRoute` method.
         *  For instance for: `$r->addRoute('GET', '/hello/{name}', ['App\Controllers\HelloController', 'greet']);`
         *  $routeInfo[1] will be `['App\Controllers\HelloController', 'greet']`
         * 
         * Hint: we can use class strings like `App\Controllers\HelloController` to create new instances of that class.
         * Hint: in PHP we can use a string to call a class method dynamically, like this: `$instance->$methodName($args);`
         */

        // TODO: invoke the controller and method using the data in $routeInfo[1]

        /**
         * $route[2] contains any dynamic parameters parsed from the URL.
         * For instance, if we add a route like:
         *  $r->addRoute('GET', '/hello/{name}', ['App\Controllers\HelloController', 'greet']);
         * and the URL is `/hello/dan-the-man`, then `$routeInfo[2][name]` will be `dan-the-man`.
         */

        // TODO: pass the dynamic route data to the controller method
        // When done, visiting `http://localhost/hello/dan-the-man` should output "Hi, dan-the-man!"
        $class = $routeInfo[1][0];
        $method = $routeInfo[1][1];
        $controller = new $class();
        $vars = $routeInfo[2];
        $controller->$method($vars);
        break;
}

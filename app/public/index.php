<?php

require __DIR__ . '/../vendor/autoload.php';

use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;
use App\Framework\Session;

Session::start();

$dispatcher = simpleDispatcher(function (RouteCollector $r) {
    $r->addRoute('GET', '/', ['App\Controllers\HomeController', 'home']);
    
    $r->addRoute('GET', '/login', ['App\Controllers\AuthController', 'login']);
    $r->addRoute('POST', '/login', ['App\Controllers\AuthController', 'login']);
    $r->addRoute('GET', '/register', ['App\Controllers\AuthController', 'register']);
    $r->addRoute('POST', '/register', ['App\Controllers\AuthController', 'register']);
    $r->addRoute('GET', '/logout', ['App\Controllers\AuthController', 'logout']);
    
    $r->addRoute('GET', '/body-measurements', ['App\Controllers\BodyMeasurementController', 'index']);
    $r->addRoute('GET', '/body-measurements/create', ['App\Controllers\BodyMeasurementController', 'create']);
    $r->addRoute('POST', '/body-measurements/create', ['App\Controllers\BodyMeasurementController', 'create']);
    $r->addRoute('POST', '/body-measurements/delete', ['App\Controllers\BodyMeasurementController', 'delete']);
    
    $r->addRoute('GET', '/my-bikes', ['App\Controllers\MyBikeController', 'index']);
    $r->addRoute('GET', '/my-bikes/create', ['App\Controllers\MyBikeController', 'create']);
    $r->addRoute('POST', '/my-bikes/create', ['App\Controllers\MyBikeController', 'create']);
    $r->addRoute('GET', '/my-bikes/{id}/update', ['App\Controllers\MyBikeController', 'update']);
    $r->addRoute('POST', '/my-bikes/{id}/update', ['App\Controllers\MyBikeController', 'update']);
    $r->addRoute('POST', '/my-bikes/{id}/delete', ['App\Controllers\MyBikeController', 'delete']);
    
    $r->addRoute('GET', '/compare', ['App\Controllers\CompareController', 'index']);
    $r->addRoute('GET', '/ranking', ['App\Controllers\RankingController', 'index']);
    $r->addRoute('GET', '/tyre-pressure', ['App\Controllers\TyrePressureController', 'index']);
    
    $r->addRoute('GET', '/api/bikes', ['App\Controllers\Api\BikeApiController', 'getAll']);
    $r->addRoute('GET', '/api/compare', ['App\Controllers\Api\CompareApiController', 'compare']);
    $r->addRoute('GET', '/api/ranking', ['App\Controllers\Api\RankingApiController', 'ranking']);
    $r->addRoute('GET', '/api/tyre-pressure', ['App\Controllers\Api\TyrePressureApiController', 'calculate']);
});

$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?');
$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

switch ($routeInfo[0]) {
    case FastRoute\Dispatcher::NOT_FOUND:
        http_response_code(404);
        echo 'Not Found';
        break;
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        http_response_code(405);
        echo 'Method Not Allowed';
        break;
    case FastRoute\Dispatcher::FOUND:
        $class = $routeInfo[1][0];
        $method = $routeInfo[1][1];
        $controller = new $class();
        $vars = $routeInfo[2];
        $controller->$method($vars);
        break;
}

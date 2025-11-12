<?php
declare(strict_types=1);

// MUST BE FIRST
session_start();

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

// Autoload
require BASE_PATH . '/vendor/autoload.php';

// App container
$app = require BASE_PATH . '/bootstrap/app.php';

// Request object
$request = Request::createFromGlobals();
$uri = $request->getPathInfo();   // MUST come before CSRF check
$method = $request->getMethod();

// CORS Preflight
if ($pre = \App\Middlewares\Cors::handlePreflight($request)) {
    $pre->send();
    exit;
}

// CSRF validation — only for POST & non-API
if ($method === 'POST' && !str_starts_with($uri, '/api/')) {

    $token = $request->request->get('_token');
    $valid = \App\Middlewares\CsrfGuard::validate($token);

    if (!$valid) {
        $app['logger']->warning('CSRF failed', [
            'uri'  => $uri,
            'sent' => $token,
            'sess' => $_SESSION['_token'] ?? null,
        ]);

        (new Response('419 Page Expired (CSRF)', 419))->send();
        exit;
    }
}

// Router
$dispatcher = require BASE_PATH . '/bootstrap/routes.php';

// Dispatch
$routeInfo = $dispatcher->dispatch($method, $uri);

switch ($routeInfo[0]) {

    case FastRoute\Dispatcher::NOT_FOUND:
        $html = $app['views']->render('errors/404');
        $response = new Response($html, 404);
        break;

    case FastRoute\Dispatcher::FOUND:
        [$handler, $vars] = [$routeInfo[1], $routeInfo[2]];

        try {
            if (is_array($handler)) {
                [$class, $methodName] = $handler;
                $controller = new $class($app);
                $result = $controller->$methodName($request, $vars);
            } else {
                $result = $handler($request, $vars, $app);
            }

            if ($result instanceof Response) {
                $response = $result;
            } elseif (is_string($result)) {
                $response = new Response($result, 200);
            } else {
                $response = new Response(json_encode($result), 200, [
                    'Content-Type' => 'application/json'
                ]);
            }

        } catch (Throwable $e) {
            $app['logger']->error('Unhandled exception', ['e' => $e]);
            if ($app['config']['app']['debug']) {
                $response = new Response("<pre>" . $e . "</pre>", 500);
            } else {
                $response = new Response("500 Internal Server Error", 500);
            }
        }
        break;

    default:
        $response = new Response("500 Routing Error", 500);
}

$response->send();

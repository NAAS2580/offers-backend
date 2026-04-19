<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/Jwt.php';
require dirname(__DIR__) . '/src/Router.php';
require dirname(__DIR__) . '/src/Routes/AuthRoutes.php';
require dirname(__DIR__) . '/src/Routes/ProductRoutes.php';
require dirname(__DIR__) . '/src/Routes/CategoryRoutes.php';

use App\Database;
use App\Router;
use App\Routes;

header('Content-Type: application/json; charset=utf-8');

// CORS — allow any local origin during development
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$router = new Router();

// ── System routes ──────────────────────────────────────────────────────────
$router->get('/health', static fn() => [
    'status'  => 'OK',
    'message' => 'offers-php API',
    'time'    => gmdate('c'),
]);

$router->get('/api/health', static fn() => [
    'success' => true,
    'data'    => ['service' => 'offers-php', 'version' => '0.2.0'],
]);

$router->get('/api/db/ping', static function (): array {
    try {
        Database::connection()->query('SELECT 1');
        return ['success' => true, 'message' => 'MySQL connection OK'];
    } catch (\Throwable $e) {
        http_response_code(503);
        return [
            'success' => false,
            'message' => 'Database unreachable',
            'error'   => ($_ENV['APP_DEBUG'] ?? 'false') === 'true' ? $e->getMessage() : null,
        ];
    }
});

// ── Feature routes ─────────────────────────────────────────────────────────
Routes\registerAuthRoutes($router);
Routes\registerProductRoutes($router);
Routes\registerCategoryRoutes($router);

// ── Dispatch ───────────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$router->dispatch($method, $path);

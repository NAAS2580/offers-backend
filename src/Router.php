<?php

declare(strict_types=1);

namespace App;

/**
 * Simple router with support for dynamic path segments like /products/:id
 */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function put(string $path, callable $handler): void
    {
        $this->routes['PUT'][$path] = $handler;
    }

    public function delete(string $path, callable $handler): void
    {
        $this->routes['DELETE'][$path] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        $routes = $this->routes[$method] ?? [];

        // 1. Exact match
        if (isset($routes[$path])) {
            $result = ($routes[$path])([]);
            if (is_array($result)) {
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
            }
            return;
        }

        // 2. Pattern match — convert :param segments to named capture groups
        foreach ($routes as $pattern => $handler) {
            $regex = preg_replace('/\/:([^\/]+)/', '/(?P<$1>[^/]+)', $pattern);
            $regex = '#^' . $regex . '$#';
            if (preg_match($regex, $path, $matches)) {
                // Keep only named captures
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $result = $handler($params);
                if (is_array($result)) {
                    echo json_encode($result, JSON_UNESCAPED_UNICODE);
                }
                return;
            }
        }

        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Not found',
            'path'    => $path,
        ], JSON_UNESCAPED_UNICODE);
    }
}

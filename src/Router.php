<?php

namespace App;

class Router
{
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        $path = rtrim($path, '/') ?: '/';

        foreach ($this->routes[$method] ?? [] as $route => $handler) {
            $pattern = preg_replace('#\{[a-z_]+\}#i', '([^/]+)', $route);
            if (preg_match('#^' . $pattern . '$#', $path, $m)) {
                array_shift($m);
                $handler(...$m);
                return;
            }
        }

        http_response_code(404);
        echo 'Sayfa bulunamadı.';
    }
}

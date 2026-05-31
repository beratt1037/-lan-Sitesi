<?php

namespace App\Core;

class Router
{
    private $routes = [];
    private $fallback;

    public function get($path, callable $handler)
    {
        $this->add(['GET', 'HEAD'], $path, $handler);
    }

    public function post($path, callable $handler)
    {
        $this->add(['POST'], $path, $handler);
    }

    public function any($path, callable $handler)
    {
        $this->add(['GET', 'HEAD', 'POST'], $path, $handler);
    }

    public function fallback(callable $handler)
    {
        $this->fallback = $handler;
    }

    public function dispatch($method, $uri)
    {
        $path = $this->normalizePath(parse_url($uri, PHP_URL_PATH) ?: '/');

        foreach ($this->routes as $route) {
            if ($route['path'] === $path && in_array($method, $route['methods'], true)) {
                call_user_func($route['handler']);
                return;
            }
        }

        if ($this->fallback) {
            call_user_func($this->fallback, $path);
            return;
        }

        http_response_code(404);
        echo 'Sayfa bulunamadi.';
    }

    private function add(array $methods, $path, callable $handler)
    {
        $this->routes[] = [
            'methods' => $methods,
            'path' => $this->normalizePath($path),
            'handler' => $handler,
        ];
    }

    private function normalizePath($path)
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}

<?php

declare(strict_types=1);

namespace App\Core;

class Router
{

    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        $this->routes[$method][ROOT_DIR . $path] = $handler;
    }

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(Request $request, Response $response): void
    {
        $method = $request->getMethod();
        $path   = $request->getPath();

        $handler = $this->routes[$method][$path] ?? null;

        if (!$handler) {
            $response->setStatusCode(404);
            $response->setHeader('Content-Type', 'text/plain; charset=utf-8');
            $response->setBody('404 Not Found');
            $response->send();
            return;
        }

        $handler($request, $response);
    }
}

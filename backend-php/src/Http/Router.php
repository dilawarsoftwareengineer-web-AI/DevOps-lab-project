<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var list<array{string, string, callable(Request, array<string,string>): Response}> */
    private array $routes = [];

    /** @param callable(Request, array<string,string>): Response $handler */
    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = [strtoupper($method), (string) $regex, $handler];
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;
        foreach ($this->routes as [$method, $regex, $handler]) {
            if (preg_match($regex, rtrim($request->path, '/') ?: '/', $m) !== 1) {
                continue;
            }
            $pathMatched = true;
            if ($method !== $request->method) {
                continue;
            }
            $params = [];
            foreach ($m as $k => $v) {
                if (is_string($k)) {
                    $params[$k] = $v;
                }
            }

            return $handler($request, $params);
        }

        return $pathMatched
            ? Response::error(405, 'Method not allowed.')
            : Response::error(404, 'Route not found.');
    }
}

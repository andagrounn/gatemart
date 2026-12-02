<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router: maps HTTP method + path patterns to controller actions.
 *
 * Paths may contain {param} placeholders, e.g. /orders/{id}/receipt.
 * Matched parameters are passed to the action in order.
 */
class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, array $action): void
    {
        $this->routes['GET'][$path] = $action;
    }

    public function post(string $path, array $action): void
    {
        $this->routes['POST'][$path] = $action;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $method = strtoupper($method);

        if (!isset($this->routes[$method])) {
            $this->abort(405);
        }

        foreach ($this->routes[$method] as $pattern => [$class, $action]) {
            $regex = '#^' . preg_replace('/\{[a-z_]+\}/', '([^/]+)', $pattern) . '$#';

            if (preg_match($regex, $path, $matches)) {
                array_shift($matches);
                $controller = new $class();
                $controller->{$action}(...$matches);

                return;
            }
        }

        // No route matched: was it a path that exists under another method?
        foreach ($this->routes[$method === 'GET' ? 'POST' : 'GET'] as $pattern => $action) {
            $regex = '#^' . preg_replace('/\{[a-z_]+\}/', '([^/]+)', $pattern) . '$#';
            if (preg_match($regex, $path)) {
                $this->abort(405);
            }
        }

        $this->abort(404);
    }

    private function abort(int $status): void
    {
        http_response_code($status);

        $view = dirname(__DIR__) . "/views/errors/{$status}.php";
        if (is_file($view)) {
            (new View())->render("errors/{$status}", ['title' => "Error {$status}"]);
        } else {
            echo $status === 404 ? 'Page not found.' : 'Request not allowed.';
        }

        exit;
    }
}

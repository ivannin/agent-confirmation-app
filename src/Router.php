<?php

declare(strict_types=1);

namespace App;

use Closure;

final class Router
{
    /** @var list<array{methods: list<string>, pattern: string, handler: Closure|array, middleware: list<Closure>}> */
    private array $routes = [];

    /**
     * @param Closure(Request): Response|array{0: object, 1: string}|Response $handler
     * @param list<Closure> $middleware
     */
    public function add(string $method, string $pattern, Closure|array $handler, array $middleware = []): void
    {
        $this->routes[] = [
            'methods' => [strtoupper($method)],
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * @param list<string> $methods
     * @param list<Closure> $middleware
     */
    public function match(array $methods, string $pattern, Closure|array $handler, array $middleware = []): void
    {
        $this->routes[] = [
            'methods' => array_map('strtoupper', $methods),
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            if (!in_array($request->method(), $route['methods'], true)) {
                continue;
            }

            $params = $this->matchPattern($route['pattern'], $request->path());

            if ($params === null) {
                continue;
            }

            $req = $request->withParams($params);

            foreach ($route['middleware'] as $middleware) {
                $result = $middleware($req);

                if ($result instanceof Response) {
                    return $result;
                }
            }

            return $this->invokeHandler($route['handler'], $req);
        }

        return Response::json(['error' => 'Not Found'], 404);
    }

    /** @return array<string, string>|null */
    private function matchPattern(string $pattern, string $path): ?array
    {
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        $params = [];

        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    private function invokeHandler(Closure|array $handler, Request $request): Response
    {
        if ($handler instanceof Closure) {
            $response = $handler($request);
        } else {
            [$class, $method] = $handler;
            $controller = new $class();
            $response = $controller->$method($request);
        }

        if (!$response instanceof Response) {
            throw new \RuntimeException('Route handler must return Response');
        }

        return $response;
    }
}

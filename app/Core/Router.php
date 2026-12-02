<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Minimal router supporting static paths and {param} placeholders.
 */
final class Router
{
    /** @var array<int,array{method:string,path:string,regex:string,handler:callable|array,middleware:array}> */
    private array $routes = [];

    /** @var callable|null */
    private $notFound = null;

    /**
     * @param callable|array{0:class-string,1:string} $handler
     * @param array<int,callable|class-string> $middleware
     */
    public function get(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('GET', $path, $handler, $middleware);
    }

    /**
     * @param callable|array{0:class-string,1:string} $handler
     * @param array<int,callable|class-string> $middleware
     */
    public function post(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('POST', $path, $handler, $middleware);
    }

    /**
     * @param callable|array{0:class-string,1:string} $handler
     * @param array<int,callable|class-string> $middleware
     */
    public function any(string $path, callable|array $handler, array $middleware = []): self
    {
        $this->add('GET', $path, $handler, $middleware);
        return $this->add('POST', $path, $handler, $middleware);
    }

    public function fallback(callable $handler): self
    {
        $this->notFound = $handler;
        return $this;
    }

    public function dispatch(?string $method = null, ?string $uri = null): void
    {
        $method = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $uri = $uri ?? request_path();
        $pathOnly = '/' . trim(parse_url($uri, PHP_URL_PATH) ?: '/', '/');
        if ($pathOnly !== '/') {
            $pathOnly = rtrim($pathOnly, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method && $route['method'] !== 'ANY') {
                continue;
            }
            if (preg_match($route['regex'], $pathOnly, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                foreach ($route['middleware'] as $middleware) {
                    $this->runMiddleware($middleware);
                }
                $this->invoke($route['handler'], $params);
                return;
            }
        }

        if ($this->notFound !== null) {
            ($this->notFound)();
            return;
        }

        http_response_code(404);
        echo 'Page not found.';
    }

    /**
     * @param callable|array{0:class-string,1:string} $handler
     * @param array<string,string> $params
     */
    private function invoke(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->{$method}($params);
            return;
        }

        $handler($params);
    }

    /**
     * @param callable|array{0:class-string,1:string} $handler
     * @param array<int,callable|class-string> $middleware
     */
    private function add(string $method, string $path, callable|array $handler, array $middleware = []): self
    {
        $path = '/' . trim($path, '/');

        $regex = preg_replace_callback(
            '/\{([a-zA-Z0-9_]+)\}/',
            static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $path
        );

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middleware' => $middleware,
        ];

        return $this;
    }

    private function runMiddleware(mixed $middleware): void
    {
        if (is_string($middleware)) {
            $middleware = new $middleware();
        }

        if (is_callable($middleware)) {
            $middleware();
            return;
        }

        if (is_object($middleware) && method_exists($middleware, 'handle')) {
            $middleware->handle();
            return;
        }

        throw new \InvalidArgumentException('Invalid route middleware.');
    }
}

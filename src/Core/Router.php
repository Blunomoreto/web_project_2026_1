<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->match(['GET'], $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->match(['POST'], $pattern, $handler);
    }

    public function match(array $methods, string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'methods' => $methods,
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        foreach ($this->routes as $route) {
            if (!in_array($method, $route['methods'], true)) {
                continue;
            }

            $regex = $this->compile($route['pattern']);

            if (!preg_match($regex, $path, $matches)) {
                continue;
            }

            $params = [];

            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            if ($params === []) {
                ($route['handler'])();
            } else {
                ($route['handler'])($params);
            }

            return;
        }

        http_response_code(404);
        echo View::render('error', [
            'pageTitle' => 'Pagina nao encontrada',
            'heading' => 'Pagina nao encontrada',
            'message' => 'A rota acessada nao existe ou nao esta disponivel no momento.',
        ]);
    }

    private function compile(string $pattern): string
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);

        return '#^' . $regex . '$#';
    }
}

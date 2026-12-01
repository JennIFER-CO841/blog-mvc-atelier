<?php
declare(strict_types=1);

namespace Blog\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $names = [];
        $regex = '';
        $offset = 0;
        preg_match_all('/\{([A-Za-z][A-Za-z0-9_]*)\}/', $pattern, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as $index => $match) {
            $position = $match[1];
            $regex .= preg_quote(substr($pattern, $offset, $position - $offset), '~');
            $name = $matches[1][$index][0];
            $names[] = $name;
            $regex .= '(?P<' . $name . '>[^/]+)';
            $offset = $position + strlen($match[0]);
        }
        $regex .= preg_quote(substr($pattern, $offset), '~');

        $this->routes[] = [strtoupper($method), '~^' . $regex . '$~D', $names, $handler];
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $requestPath = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
        $basePath = defined('APP_BASE_PATH') ? APP_BASE_PATH : '';

        if ($basePath !== '' && ($requestPath === $basePath || str_starts_with($requestPath, $basePath . '/'))) {
            $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
        }
        $requestPath = '/' . trim($requestPath, '/');
        if ($requestPath === '/') {
            $requestPath = '/';
        }

        foreach ($this->routes as [$routeMethod, $regex, $names, $handler]) {
            if ($routeMethod !== $method || !preg_match($regex, $requestPath, $matches)) {
                continue;
            }

            $params = [];
            foreach ($names as $name) {
                $params[$name] = $matches[$name];
            }
            $handler($params);
            return;
        }

        throw new HttpException(404, 'La page demandée est introuvable.');
    }
}

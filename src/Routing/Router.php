<?php

declare(strict_types=1);

namespace Rocket\Routing;

use Closure;
use LogicException;
use Rocket\Http\HttpException;

final class Router
{
    /** @var array<string, Route> */
    private array $routes = [];

    private bool $sorted = true;

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function add(string $method, string $path, array|Closure $handler): Route
    {
        $route = new Route(strtoupper($method), $path, $handler);

        if (isset($this->routes[$route->shape()])) {
            throw new LogicException("Duplicate route: {$route->method} {$route->path}");
        }

        $this->sorted = false;

        return $this->routes[$route->shape()] = $route;
    }

    /**
     * @return list<Route>
     */
    public function routes(): array
    {
        if (!$this->sorted) {
            uasort($this->routes, static fn(Route $a, Route $b): int => strcmp($a->specificity(), $b->specificity()));
            $this->sorted = true;
        }

        return array_values($this->routes);
    }

    public function match(string $method, string $path): RouteMatch
    {
        $method = strtoupper($method);
        $found = [];

        foreach ($this->routes() as $route) {
            $parameters = $route->parametersFor($path);

            if ($parameters !== null) {
                $found[$route->method] ??= new RouteMatch($route, $parameters);
            }
        }

        $match = $found[$method] ?? ($method === 'HEAD' ? $found['GET'] ?? null : null);

        if ($match !== null) {
            return $match;
        }

        if ($found === []) {
            throw new HttpException(404, 'Not Found');
        }

        throw new HttpException(405, 'Method Not Allowed', ['Allow' => implode(', ', array_keys($found))]);
    }
}

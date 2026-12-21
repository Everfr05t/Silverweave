<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

/**
 * @internal
 */
final class RouteIndex
{
    /** @var array<string, array<string, Route>> */
    private array $staticRoutes = [];

    /** @var array<string, list<Route>> */
    private array $dynamicRoutes = [];

    /** @var array<string, true> */
    private array $dirtyMethods = [];

    /** @var array<string, string> */
    private array $methods = [];

    /** @var array<int, int> */
    private array $registrationOrder = [];

    public function add(Route $route): void
    {
        $this->registrationOrder[spl_object_id($route)] = count($this->registrationOrder);
        $method = $route->method();
        $key = self::methodKey($method);

        $this->methods[$key] = $method;
        if (!$route->isDynamic()) {
            $this->staticRoutes[$key][$route->path()] = $route;
            return;
        }

        $this->dynamicRoutes[$key][] = $route;
        $this->dirtyMethods[$key] = true;
    }

    public function resolve(string $method, string $path): ?RouteMatch
    {
        $key = self::methodKey($method);

        $staticRoute = $this->staticRoutes[$key][$path] ?? null;
        if ($staticRoute !== null) {
            return new RouteMatch($staticRoute);
        }

        foreach ($this->sortedDynamicRoutes($key) as $route) {
            $parameters = $route->matchParameters($path);
            if ($parameters !== null) {
                return new RouteMatch($route, $parameters);
            }
        }

        return null;
    }

    public function resolveAny(string $path): ?RouteMatch
    {
        $best = null;

        foreach ($this->methods as $method) {
            $match = $this->resolve($method, $path);
            if ($match === null) {
                continue;
            }
            if ($best === null) {
                $best = $match;
                continue;
            }

            $comparison = RoutePrecedence::compare($match->route(), $best->route());
            if ($comparison < 0 || ($comparison === 0
                && $this->registrationOrder[spl_object_id($match->route())] < $this->registrationOrder[spl_object_id($best->route())])) {
                $best = $match;
            }
        }

        return $best;
    }

    /**
     * @return list<string>
     */
    public function methodsForPath(string $path): array
    {
        $methods = [];

        foreach ($this->methods as $method) {
            if ($this->resolve($method, $path) !== null) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    /**
     * @return list<Route>
     */
    private function sortedDynamicRoutes(string $key): array
    {
        $routes = $this->dynamicRoutes[$key] ?? [];

        if (isset($this->dirtyMethods[$key])) {
            usort($routes, RoutePrecedence::compare(...));

            $this->dynamicRoutes[$key] = $routes;

            unset($this->dirtyMethods[$key]);
        }

        return $routes;
    }

    private static function methodKey(string $method): string
    {
        return 'method:' . $method;
    }
}

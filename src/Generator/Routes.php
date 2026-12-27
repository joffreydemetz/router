<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router\Generator;

use JDZ\Router\RouterException;

/**
 * A set of generated routes keyed by URL, exported as a YAML-ready array keyed by
 * route name (two URLs with the same name keep the last one).
 */
class Routes
{
    /** @var array<string, Route> */
    protected array $routes = [];

    /**
     * @param array<mixed>  $routes  Route objects or arrays `[url, name?, vars?, json?]`
     */
    public function __construct(array $routes = [])
    {
        if (!empty($routes)) {
            $this->addRoutes($routes);
        }
    }

    /**
     * The route of a URL: the one already set (its vars merged), or a new one (not added).
     *
     * @param array<string, mixed>  $vars
     */
    public function createRoute(string $url, string $name = '', array $vars = [], bool $json = false): Route
    {
        if (isset($this->routes[$url])) {
            $route = $this->routes[$url];
            if ($vars) {
                $route->setVars($vars);
            }
        } else {
            $route = new Route($url, $name, $vars, $json);
        }
        return $route;
    }

    /**
     * Set a route by its URL.
     *
     * @throws RouterException  the URL is set and $replace is false
     */
    public function addRoute(Route $route, bool $replace = true): Route
    {
        if (isset($this->routes[$route->getUrl()])) {
            if (false === $replace) {
                throw new RouterException('Route ' . $route->getUrl() . ' is already set and cannot be replaced');
            }
        }

        $this->routes[$route->getUrl()] = $route;

        return $this->routes[$route->getUrl()];
    }

    /**
     * Add routes (Route objects or arrays).
     *
     * @param array<mixed>  $routes  Route objects or arrays `[url, name?, vars?, json?]`
     * @param bool  $replace  replace a URL already set (a RouterException otherwise)
     * @param bool  $reset    drop the routes set before
     *
     * @throws RouterException  a URL already set, or something that is not a route
     */
    public function addRoutes(array $routes, bool $replace = false, bool $reset = false): void
    {
        if ($reset) {
            $this->routes = [];
        }

        foreach ($routes as $route) {
            if (!$route instanceof Route) {
                $route = $this->fromArray($route);
            }

            if (isset($this->routes[$route->getUrl()])) {
                if (false === $replace) {
                    throw new RouterException('Route ' . $route->getUrl() . ' is already set');
                }
                unset($this->routes[$route->getUrl()]);
            }

            $this->addRoute($route);
        }
    }

    /**
     * A route out of `[url, name?, vars?, json?]`.
     */
    private function fromArray(mixed $route): Route
    {
        $route = \is_array($route) ? $route : [];
        $url = $route['url'] ?? null;
        $name = $route['name'] ?? '';
        $vars = $route['vars'] ?? [];

        if (!\is_string($url) || !\is_scalar($name) || !\is_array($vars)) {
            throw new RouterException('Routes takes ' . Route::class . ' objects, or arrays with a url and optionally a name, vars and json');
        }

        /** @var array<string, mixed> $vars */
        return new Route($url, (string) $name, $vars, (bool) ($route['json'] ?? false));
    }

    /**
     * The routes for a YAML dump: route name => Route::toArray().
     *
     * @return array<string, array<string, mixed>>
     */
    public function export(): array
    {
        $routes = [];
        foreach ($this->routes as $route) {
            $routes[$route->getName()] = $route->toArray();
        }
        return $routes;
    }

    /**
     * Route::toArray() of each route, in order.
     *
     * @return list<array<string, mixed>>
     */
    public function getRoutes(): array
    {
        $routes = [];
        foreach ($this->routes as $route) {
            $routes[] = $route->toArray();
        }
        return $routes;
    }

    /**
     * The route of a URL, or null.
     */
    public function getRoute(string $url): ?Route
    {
        return $this->routes[$url] ?? null;
    }

    /**
     * The route of a URL.
     *
     * @throws RouterException  not set
     */
    public function get(string $url): Route
    {
        return $this->getRoute($url) ?? throw new RouterException('Route ' . $url . ' not found');
    }
}

<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router\Generator;

use JDZ\Router\Generator\Route;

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
     * @throws \Exception  the URL is set and $replace is false
     */
    public function addRoute(Route $route, bool $replace = true): Route
    {
        if (isset($this->routes[$route->getUrl()])) {
            if (false === $replace) {
                throw new \Exception('Route ' . $route->getUrl() . ' is already set and cannot be replaced');
            }
        }

        $this->routes[$route->getUrl()] = $route;

        return $this->routes[$route->getUrl()];
    }

    /**
     * Add routes (Route objects or arrays).
     *
     * @param array<mixed>  $routes  Route objects or arrays `[url, name?, vars?, json?]`
     * @param bool  $replace  replace a URL already set (an \Exception otherwise)
     * @param bool  $reset    drop the routes set before
     *
     * @throws \InvalidArgumentException  a RouteInterface that is not a Route (2.1.0; a TypeError before)
     */
    public function addRoutes(array $routes, bool $replace = false, bool $reset = false): void
    {
        if ($reset) {
            $this->routes = [];
        }

        foreach ($routes as $route) {
            if ($route instanceof RouteInterface && !$route instanceof Route) {
                throw new \InvalidArgumentException('Routes takes ' . Route::class . ' objects or route arrays, not ' . \get_class($route));
            }

            if (!($route instanceof RouteInterface)) {
                $route = $this->createRoute($route['url'], $route['name'] ?? '', $route['vars'] ?? [], $route['json'] ?? false);
            }

            if (isset($this->routes[$route->getUrl()])) {
                if (false === $replace) {
                    throw new \Exception('Route ' . $route->getUrl() . ' is already set');
                }
                unset($this->routes[$route->getUrl()]);
            }

            $this->addRoute($route);
        }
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
            list($routeName, $routeTitle, $routeJson, $routeData) = $route->export();
            $routes[$routeName] = $routeData;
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
     * The route of a URL, or false.
     */
    public function getRoute(string $url): Route|false
    {
        return $this->routes[$url] ?? false;
    }

    /**
     * The route of a URL.
     *
     * @throws \Exception  not set
     */
    public function get(string $url): Route
    {
        if (false === ($route = $this->getRoute($url))) {
            throw new \Exception('Route ' . $url . ' not found');
        }

        return $route;
    }
}

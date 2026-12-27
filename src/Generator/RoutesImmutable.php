<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router\Generator;

use JDZ\Router\Generator\Routes;
use JDZ\Router\Generator\Route;
use JDZ\Router\Generator\RouteInterface;

/**
 * Routes whose URLs, once set, cannot be replaced (new URLs can still be added).
 */
class RoutesImmutable extends Routes
{
    /**
     * A new route; a URL already set is an \Exception.
     *
     * @param array<string, mixed>  $vars
     */
    public function createRoute(string $url, string $name = '', array $vars = [], bool $json = false): Route
    {
        if (isset($this->routes[$url])) {
            throw new \Exception('Routes are immutable');
        }

        return parent::createRoute($url, $name, $vars, $json);
    }

    /**
     * @throws \Exception  the URL is already set
     */
    public function addRoute(Route $route, bool $replace = false): Route
    {
        if (isset($this->routes[$route->getUrl()])) {
            throw new \Exception('Routes are immutable');
        }

        return parent::addRoute($route);
    }

    /**
     * @throws \Exception  $replace or $reset, or a URL already set (all of them listed)
     */
    public function addRoutes(array $routes, bool $replace = false, bool $reset = false): void
    {
        if (true === $reset || $replace) {
            throw new \Exception('Routes are immutable');
        }

        $errors = [];
        foreach ($routes as $route) {
            if ($route instanceof RouteInterface) {
                $url = $route->getUrl();
            } else {
                $url = $route['url'] ?? '';
            }
            if (isset($this->routes[$url])) {
                $errors[] = $url;
            }
        }

        if ($errors) {
            throw new \Exception('Routes are immutable (cannot modify): ' . ' - ' . implode("\n" . ' - ', $errors));
        }

        parent::addRoutes($routes, false, $reset);
    }
}

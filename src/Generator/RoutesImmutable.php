<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router\Generator;

use JDZ\Router\RouterException;

/**
 * Routes whose URLs, once set, cannot be replaced (new URLs can still be added).
 */
class RoutesImmutable extends Routes
{
    /**
     * A new route; a URL already set is a RouterException.
     *
     * @param array<string, mixed>  $vars
     */
    public function createRoute(string $url, string $name = '', array $vars = [], bool $json = false): Route
    {
        if (isset($this->routes[$url])) {
            throw new RouterException('Routes are immutable');
        }

        return parent::createRoute($url, $name, $vars, $json);
    }

    /**
     * @throws RouterException  the URL is already set
     */
    public function addRoute(Route $route, bool $replace = false): Route
    {
        if (isset($this->routes[$route->getUrl()])) {
            throw new RouterException('Routes are immutable');
        }

        return parent::addRoute($route);
    }

    /**
     * @throws RouterException  $replace or $reset, or a URL already set (all of them listed)
     */
    public function addRoutes(array $routes, bool $replace = false, bool $reset = false): void
    {
        if (true === $reset || $replace) {
            throw new RouterException('Routes are immutable');
        }

        $errors = [];
        foreach ($routes as $route) {
            $url = $route instanceof Route ? $route->getUrl() : (\is_array($route) ? $route['url'] ?? null : null);

            if (\is_string($url) && isset($this->routes[$url])) {
                $errors[] = $url;
            }
        }

        if ($errors) {
            throw new RouterException('Routes are immutable (cannot modify): ' . ' - ' . implode("\n" . ' - ', $errors));
        }

        parent::addRoutes($routes, false, $reset);
    }
}

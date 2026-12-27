<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router;

use JDZ\Router\Router;
use JDZ\Router\RouterException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Matches the request through a Router and pushes the route into the request:
 * the `$attrs_props` keys become request attributes, every other route variable
 * (and the `$query_props` keys) a query parameter.
 */
class Route
{
    protected Router $router;
    protected Request $request;
    private bool $isJson = false;

    /** @var string[] route variables set as request attributes */
    protected array $attrs_props = ['_format', '_route', 'controller'];
    /** @var string[] of those, the ones also kept as query parameters */
    protected array $query_props = ['controller'];

    public function __construct(Router $router, Request $request)
    {
        $this->router = $router;
        $this->request = $request;
    }

    /**
     * Whether the matched route has `_format: json` (after load()).
     */
    public function isJson(): bool
    {
        return $this->isJson;
    }

    /**
     * Match the request and push the route into it.
     *
     * @throws RouterException  no route matches (getRequestUri() / getRequestPath() tell which)
     */
    public function load(): void
    {
        if (false === ($parameters = $this->router->match())) {
            $path = '/' . trim($this->request->getPathInfo(), '/') . '/';
            $e = new RouterException('Route not found');
            $e->setRequestUri($this->request->getRequestUri());
            $e->setRequestPath($path);
            throw $e;
        }

        $this->parse($parameters);

        if ('json' === $this->request->attributes->get('_format')) {
            $this->isJson = true;
        }
    }

    /**
     * Route variables into the request; a route variable wins over a query parameter of
     * the same name, the other query values stay as Symfony decoded them.
     *
     * @param array<string, mixed>  $vars
     */
    protected function parse(array $vars): void
    {
        foreach ($this->attrs_props as $key) {
            if (isset($vars[$key])) {
                $this->request->attributes->set($key, $vars[$key]);

                if (!in_array($key, $this->query_props, true)) {
                    unset($vars[$key]);
                }
            }
        }

        // the query values as Symfony decoded them (the raw query string is still
        // URL-encoded); a route variable wins over a query parameter of the same name
        foreach ($this->request->query->all() as $k => $v) {
            if (!isset($vars[$k])) {
                $vars[$k] = $v;
            }
        }

        foreach ($vars as $key => $value) {
            $this->request->query->set($key, $value);
        }
    }
}

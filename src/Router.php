<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router;

use JDZ\Router\Contract\RouterInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Loader\YamlFileLoader;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Routes loaded from YAML files (symfony/routing), matched against the request,
 * and URLs generated from them; plus a map of old paths redirected to new ones.
 */
class Router implements RouterInterface
{
    private readonly RouteCollection $collection;
    private readonly RequestContext $requestContext;
    /** @var array<string, string> old path => new path, both "/x/" */
    private array $redirectPaths = [];

    /**
     * @param string  $basePath  the folder of the routes files (with its trailing slash)
     * @param Request  $request  the request to match; also the context of the generated URLs
     */
    public function __construct(private readonly string $basePath, private readonly Request $request)
    {
        $this->requestContext = new RequestContext();
        $this->requestContext->fromRequest($this->request);

        $this->collection = new RouteCollection();
    }

    /**
     * Add the routes of a YAML file (symfony/routing format), relative to the base path.
     *
     * A missing file adds nothing and is not an error (optional route files). A NUL byte
     * in the path is a RouterException.
     *
     *
     * @throws RouterException  the file cannot be loaded
     */
    public function addYml(string $path): static
    {
        if (str_contains($this->basePath . $path, "\0")) {
            throw new RouterException('A routes file path cannot hold a NUL byte');
        }

        if (file_exists($this->basePath . $path)) {
            try {
                $locator = new FileLocator([$this->basePath]);
                $loader = new YamlFileLoader($locator);

                $collection = $loader->load($path);

                $this->collection->addCollection($collection);
            } catch (\Throwable $e) {
                throw new RouterException('Error loading routes from "' . $path . '"', 0, $e);
            }
        }

        return $this;
    }

    /**
     * Old paths and their new ones (`'/old/' => '/new/'`; slashes trimmed and re-added).
     * Only getRoute() follows them; match() ignores them.
     *
     * @param array<string, string>  $redirects
     *
     * @throws RouterException  an empty or a same-path pair
     */
    public function addRedirectPaths(array $redirects): static
    {
        foreach ($redirects as $from => $to) {
            // a numeric path (2024) comes back from the array as an int
            $from = trim((string) $from, '/');
            $to = trim($to, '/');

            if ($from === $to) {
                throw new RouterException('Invalid redirect path: "' . $from . '" => "' . $to . '"');
            }

            $this->redirectPaths['' === $from ? '/' : '/' . $from . '/'] = '' === $to ? '/' : '/' . $to . '/';
        }

        return $this;
    }

    /**
     * The route variables of a path (`_route`, the defaults, the placeholders), or null.
     *
     * null when no route matches, including a route that exists for another method
     * (405) or scheme. Any other error (a broken route, a condition without
     * symfony/expression-language) is thrown.
     *
     * @param string|null  $pathinfo  the request's path info when null
     * @return array<mixed>|null
     */
    public function match(?string $pathinfo = null): ?array
    {
        $pathinfo ??= $this->request->getPathInfo();

        $matcher = new UrlMatcher($this->collection, $this->requestContext);

        try {
            return $matcher->match($pathinfo);
        } catch (RoutingException) {
            // no route, or not for this method / scheme
            return null;
        }
    }

    /**
     * The URL of a named route ('home' when null), relative unless $absolute.
     *
     * @param array<string, mixed>  $params  placeholders; the others become the query string
     *
     * @throws RouterException  an unknown route, a missing or an invalid parameter
     *                          (Symfony's exception is getPrevious())
     */
    public function url(?string $name = null, array $params = [], bool $absolute = false): string
    {
        $name ??= 'home';

        try {
            $generator = new UrlGenerator($this->collection, $this->requestContext);

            if (true === $absolute) {
                return $generator->generate($name, $params, UrlGenerator::ABSOLUTE_URL);
            }

            return $generator->generate($name, $params);
        } catch (RouteNotFoundException $e) {
            throw new RouterException('Url not found for "' . $name . '"', 0, $e);
        } catch (MissingMandatoryParametersException|InvalidParameterException $e) {
            throw new RouterException('Url of "' . $name . '" cannot be built: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * The Symfony route of a path, or null; follows the redirect map (a cycle ends it)
     * and then sets the target as the `_redirect` attribute of the request.
     *
     * @param string|null  $pathinfo  the request's path info when null
     */
    public function getRoute(?string $pathinfo = null): ?Route
    {
        return $this->findRoute($pathinfo ?? $this->request->getPathInfo(), []);
    }

    /**
     * @param list<string>  $redirectedFrom  the paths already redirected from: a redirect cycle ends the search
     */
    private function findRoute(string $pathinfo, array $redirectedFrom): ?Route
    {
        foreach ($this->collection as $route) {
            $compiledRoute = $route->compile();

            // check the static prefix of the URL first. Only use the more expensive preg_match when it matches
            if ('' !== $compiledRoute->getStaticPrefix() && !str_starts_with($pathinfo, $compiledRoute->getStaticPrefix())) {
                continue;
            }

            if (!preg_match($compiledRoute->getRegex(), $pathinfo)) {
                continue;
            }

            if ($compiledRoute->getHostRegex() && !preg_match($compiledRoute->getHostRegex(), $this->requestContext->getHost())) {
                continue;
            }

            $hasRequiredScheme = !$route->getSchemes() || $route->hasScheme($this->requestContext->getScheme());
            if ($requiredMethods = $route->getMethods()) {
                $method = $this->requestContext->getMethod();

                // HEAD and GET are equivalent as per RFC
                if ('HEAD' === $method) {
                    $method = 'GET';
                }

                if (!in_array($method, $requiredMethods, true)) {
                    continue;
                }
            }

            if (!$hasRequiredScheme) {
                continue;
            }

            return $route;
        }

        $redirect = $this->redirectPaths[$pathinfo] ?? null;

        if (null !== $redirect && !in_array($redirect, $redirectedFrom, true)) {
            $this->request->attributes->set('_redirect', $redirect);
            return $this->findRoute($redirect, [...$redirectedFrom, $pathinfo]);
        }

        return null;
    }

    /**
     * `https://<host>/<path>/` of the request. The host is the request's Host header:
     * configure Request::setTrustedHosts() so a client cannot choose it.
     */
    public function getCurrentUrl(): string
    {
        return 'https://' . $this->request->getHost() . '/' . $this->getCurrentPath();
    }

    /**
     * The request path without its leading slash, with a trailing one ('' for the home).
     */
    public function getCurrentPath(): string
    {
        $path = trim($this->request->getPathInfo(), '/');

        return '' === $path ? '' : $path . '/';
    }

    /**
     * The loaded routes: name => path.
     *
     * @return array<string, string>
     */
    public function getRoutes(): array
    {
        $routes = [];
        foreach ($this->collection as $name => $route) {
            $routes[$name] = $route->getPath();
        }
        return $routes;
    }
}

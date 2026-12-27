# JDZ Router

`Router` is a PHP routing library built on top of the **Symfony Routing** component. It provides a clean and intuitive API for managing routes, generating URLs, and handling HTTP requests in your web applications.

## Features

- Built on the **Symfony Routing** component for robust routing capabilities.
- Generate routes programmatically and export to YAML format.
- Load routes from YAML files with support for multiple file sources.
- Route matching with automatic request parameter parsing.
- URL generation for named routes (relative and absolute).
- Redirect path management for legacy URL handling.
- Support for JSON endpoints with automatic format detection.
- HTTP method constraints (GET, POST, etc.).
- Route parameter requirements and defaults.
- Immutable route collections for read-only configurations.

## Installation

Add the package to your project using **Composer**:

```bash
composer require jdz/router
```

## Requirements

- PHP 8.5 or higher (tested on 8.5 and 8.6); on PHP 8.2 to 8.4, use the 2.1 line (`^2.1`)
- symfony/config, symfony/http-foundation, symfony/routing, symfony/string and symfony/yaml, 7.4 or 8 (installed with the package; the older releases have security advisories)

## Usage

For a complete example, check the `examples` folder in the repository.

### Basic Router Setup

```php
use JDZ\Router\Router;
use Symfony\Component\HttpFoundation\Request;

$request = Request::createFromGlobals();
$router = new Router(__DIR__ . '/routes/', $request);

// Load routes from YAML files
$router->addYml('routes.yml');
$router->addYml('api-routes.yml');
```

A missing file adds nothing and is not an error, so optional route files can be listed. A file that cannot be parsed, or a path with a NUL byte, is a `RouterException`.

### Generating Routes

```php
use JDZ\Router\Generator\Routes;
use JDZ\Router\Generator\Route;

$routes = new Routes();

// Add routes using Route objects
$routes->addRoutes([
    new Route('/home/', 'Home', [
        'component' => 'main',
        'task' => 'home',
    ]),
    
    new Route('/search/', 'Search', [
        'component' => 'search',
        'task' => 'display',
    ]),
]);

// Add route using array notation
$routes->addRoutes([
    [
        'url' => '/contact/',
        'name' => 'Contact',
        'vars' => [
            'component' => 'contact',
            'task' => 'form',
        ],
    ],
]);

// Create and add a route
$route = $routes->createRoute('/about/', 'About', [
    'component' => 'page',
    'task' => 'display',
    'slug' => 'about',
]);
$routes->addRoute($route);
```

A URL is set once: `addRoutes($routes, true)` replaces the ones already there, and `addRoutes($routes, false, true)` starts from an empty set. A URL already set, or something that is not a route, is a `RouterException`.

### Export Routes to YAML

```php
use Symfony\Component\Yaml\Yaml;

// Export routes to array format
$routesArray = $routes->export();

// Write to YAML file
$yamlContent = Yaml::dump($routesArray, 4, 2);
file_put_contents('routes.yml', $yamlContent);
```

Example YAML output:

```yaml
home:
    path: /home/
    defaults:
        component: main
        task: home

search:
    path: /search/
    defaults:
        component: search
        task: display
```

`methods`, `requirements` and `options` appear when set. `export()` keys the routes by name: two URLs with the same name keep the last one.

### Route Matching

```php
// Match the current request
$match = $router->match();

if (null !== $match) {
    $component = $match['component'];
    $task = $match['task'];
    // Handle the matched route
}

// Match a specific path
$match = $router->match('/search/');
```

`match()` returns `null` when no route matches, including a route that exists for another method (405) or scheme. Any other error (a broken route, a `condition` without symfony/expression-language) is thrown. It does not follow the redirect paths.

### URL Generation

```php
// Generate URL for a named route
$url = $router->url('search');
// Returns: /search/

// Generate URL with parameters
$url = $router->url('userProfile', ['id' => 123]);
// Returns: /user/123/

// Generate absolute URL
$absoluteUrl = $router->url('search', [], true);
// Returns: https://example.com/search/
```

Without a name, `url()` builds `home`. An unknown route, a missing or an invalid parameter is a `RouterException` (Symfony's exception is `getPrevious()`).

### Loading Routes into Application

```php
$route = new \JDZ\Router\Route($router, $request);

try {
    $route->load();
    
    // Check if it's a JSON endpoint
    if ($route->isJson()) {
        header('Content-Type: application/json');
    }
    
    // Access parsed parameters
    $component = $request->query->get('component');
    $task = $request->query->get('task');
    
} catch (\JDZ\Router\RouterException $e) {
    // Handle route not found
    http_response_code(404);
    echo 'Page not found';
}
```

`load()` puts the route variables in `$request->query`, next to the query-string parameters as Symfony decoded them (`?q=caf%C3%A9` reads `café`). A route variable wins over a query parameter of the same name. The first argument is any `Contract\RouterInterface`.

### Redirect Management

```php
// Add redirect paths for legacy URLs
$router->addRedirectPaths([
    '/old-path/' => '/new-path/',
    '/legacy/page/' => '/page/',
]);
```

Only `getRoute()` follows them (a cycle ends the search); it then sets the target path as the `_redirect` attribute of the request. `match()` and `Route::load()` ignore them.

### Other methods

- `getRoute(?string $pathinfo = null)`: the Symfony `Route` of a path (the request's when null), or `null`.
- `getCurrentUrl()`: `https://<host>/<path>/` of the request. The host comes from the request's Host header: configure `Request::setTrustedHosts()` so a client cannot choose it.
- `getCurrentPath()`: the request path without its leading slash, with a trailing one (`''` for the home).
- `getRoutes()`: name => path of the loaded routes.
- `NullRouter` implements the same `Contract\RouterInterface` with no routes: `match()` and `getRoute()` give `null`, the URLs `''`.

The snippets below build routes with `JDZ\Router\Generator\Route`.

### JSON Routes

```php
// Routes with JSON format
$route = new Route('/json/api/', 'ApiEndpoint', [
    'component' => 'api',
    'task' => 'getData',
], true); // true indicates JSON format

// In YAML:
# apiEndpoint:   (names are camel-cased)
#     path: /json/api/
#     defaults:
#         _format: json
#         component: api
#         task: getData
#     requirements:
#         _format: json
```

### HTTP Method Constraints

```php
$route = new Route('/form/', 'ContactForm', [
    'component' => 'contact',
    'task' => 'form',
]);
$route->setMethods(['GET', 'POST']);
```

### Route Options

```php
$route = new Route('/vault/', 'Vault', [
    'component' => 'secure',
]);
$route->setOption('ignoreLastUrl', true);
```

### Immutable Routes

```php
use JDZ\Router\Generator\RoutesImmutable;

// URLs set once cannot be replaced; new URLs can still be added
$immutableRoutes = new RoutesImmutable([
    new Route('/home/', 'Home'),
    new Route('/about/', 'About'),
]);

// Add new routes (allowed)
$immutableRoutes->addRoute(new Route('/contact/', 'Contact'));

// Try to modify existing route (throws exception)
try {
    $immutableRoutes->addRoute(new Route('/home/', 'HomeModified'));
} catch (\JDZ\Router\RouterException $e) {
    // Routes are immutable
}
```

## Testing

To run the tests:

```bash
composer test
```

Or directly with PHPUnit:

```bash
vendor/bin/phpunit --colors=always --testdox
```

## Changelog and upgrade

See [CHANGELOG.md](CHANGELOG.md). Coming from 2.x: read [UPGRADE.md](UPGRADE.md).

## License

This project is licensed under the MIT License - see the LICENSE file for details.

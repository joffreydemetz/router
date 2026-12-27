# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6, with Symfony 7.4 or 8. The same requests match the same routes. On PHP
8.2 to 8.4, stay on the 2.1 line (`^2.1`): it still gets fixes.

### `null`, no longer `false`

`match()` and `getRoute()` (`Router`, `NullRouter`, `Contract\RouterInterface`) and `Generator\Routes::getRoute()` give
`null` when nothing is found. A strict test is never true any more, and nothing warns you: look for it first.

```php
// 2.x
if (false === ($match = $router->match())) {
// 3.0.0
if (null === ($match = $router->match())) {
```

If you implement `RouterInterface`, declare `match(): ?array` and `getRoute(): ?Route`.

### Removed

| 2.x | 3.0.0 |
|---|---|
| `JDZ\Router\NoRoutesException` (never thrown) | your own exception, or `RouterException` |
| `JDZ\Router\Generator\RouteInterface` | `JDZ\Router\Generator\Route` |

### Your own `JDZ\Router\Route`

- `$router` is a `protected RouterInterface`. A class that declares it again must give it the same type.
- `$attrs_props` and `$query_props` do not change.

### Also in 3.0.0

- `Generator\Routes` and `RoutesImmutable` throw a `RouterException`: a `catch (\Exception)` still catches it. A route
  that is neither an object nor an array with a `url` is one too (it was an `\InvalidArgumentException` or a
  `TypeError`).
- `addRoutes($routes, true)` replaces the route of a URL when you give an array, as it did for an object. To merge vars
  into the route already set, use `createRoute()`.
- Fluent methods return `static`: an override must declare it.
- `declare(strict_types=1)` in every file. How your code calls the package does not change.
- PHPUnit 13 for the package's own tests.

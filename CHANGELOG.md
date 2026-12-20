# Changelog

## 2.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- `symfony/yaml` is required: `addYml()`, the only way to load routes, needs it (it was a dev dependency).
- Symfony floors raised to the fixed releases of the 2026-12 advisories: config and yaml `^7.4.23`, http-foundation and routing `^7.4.27`.
- `match()` returns `false` for a routing miss only (no route, another method or scheme). Any other error, such as a route `condition` without symfony/expression-language, is thrown: it was turned into `false`, so into a 404.
- `url()` throws a `RouterException` for a missing or an invalid parameter too (Symfony's exception is `getPrevious()`); only an unknown route was wrapped.
- `addYml()`: a path holding a NUL byte is a `RouterException` on every PHP version (8.6 threw a `ValueError`, 8.2–8.5 skipped the file). A missing file is still not an error.
- `Generator\Routes::addRoutes()`: a `RouteInterface` that is not a `Generator\Route` is an `\InvalidArgumentException` naming the class; it was a `TypeError`.
- Unused state removed: the allowed methods and schemes `getRoute()` collected and never exposed, `Route`'s stored parameters.
- Docblocks on every class and method.
- README: requirements (8.2 to 8.6, Symfony 7.4), a missing routes file, what `match()` and `url()` return or throw, redirects (`getRoute()` only, the `_redirect` attribute), `getRoute()`, `getCurrentUrl()` and trusted hosts, `getCurrentPath()`, `getRoutes()`, `NullRouter`; the YAML sample without the `methods` it does not write, the camel-cased JSON route name, which `Route` each snippet means, no test count.
- Example: plain-text output, no `exit()`, the comment on `export()`.
- composer.json description and keywords. PHPUnit fails on a deprecation.

## 2.0.4 — 2026-12-18

- `Route` keeps the query values as Symfony decoded them; they were replaced by their URL-encoded form.

## 2.0.3 — 2026-10-10

- A redirect cycle recursed until memory ran out; tests for redirects and a missing routes file.

## 2.0.2 — 2026-10-10

- Generated route titles are humanised (`Example route`; the result was dropped).

## 2.0.1 — 2026-04-09

- PHPUnit 11.

## 2.0.0 — 2025-12-11

- PHP 8.2; the automatic JSON path detection removed; a test suite and a README.

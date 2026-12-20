# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.1`: 2.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.1` branch.

### Requirements

- PHP 8.5 or later.

### Strict types

Every file declares `strict_types=1`. `addRedirectPaths()` takes string keys and values: a numeric key such as `2024` is cast to an int by PHP and must be written `'/2024/'`.

### Changed

- Fluent methods return `static`.

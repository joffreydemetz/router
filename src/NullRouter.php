<?php

declare(strict_types=1);

namespace JDZ\Router;

use JDZ\Router\Contract\RouterInterface;
use Symfony\Component\Routing\Route;

/**
 * A router with no routes: no match, empty URLs (where no routing is wanted).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class NullRouter implements RouterInterface
{
    public function url(?string $name = null, array $params = [], bool $absolute = false): string
    {
        return '';
    }

    public function match(?string $pathinfo = null): ?array
    {
        return null;
    }

    public function getRoute(?string $pathinfo = null): ?Route
    {
        return null;
    }

    public function getCurrentUrl(): string
    {
        return '';
    }

    public function getCurrentPath(): string
    {
        return '';
    }

    public function getRoutes(): array
    {
        return [];
    }
}

<?php

declare(strict_types=1);

namespace JDZ\Router\Contract;

use Symfony\Component\Routing\Route;

/**
 * What the application asks of a router (Router, NullRouter).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface RouterInterface
{
    /**
     * The URL of a named route ('home' when null), relative unless $absolute.
     *
     * @param array<string, mixed>  $params
     */
    public function url(?string $name = null, array $params = [], bool $absolute = false): string;

    /**
     * The route variables of a path (the request's when null), or false.
     *
     * @return array<string, mixed>|false
     */
    public function match(?string $pathinfo = null): array|false;

    /**
     * The route of a path (the request's when null), or false.
     */
    public function getRoute(?string $pathinfo = null): Route|false;

    /**
     * The absolute URL of the request.
     */
    public function getCurrentUrl(): string;

    /**
     * The request path without its leading slash, with a trailing one.
     */
    public function getCurrentPath(): string;

    /**
     * name => path.
     *
     * @return array<string, string>
     */
    public function getRoutes(): array;
}

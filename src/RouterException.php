<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router;

/**
 * A routing error: no route matched (Route::load()), a URL cannot be built, a routes
 * file cannot be loaded, an invalid redirect.
 */
class RouterException extends \RuntimeException
{
    private string $requestUri = '';
    private string $requestPath = '';

    public function setRequestUri(string $requestUri): static
    {
        $this->requestUri = $requestUri;
        return $this;
    }

    /**
     * The request URI that matched no route.
     */
    public function getRequestUri(): string
    {
        return $this->requestUri;
    }

    public function setRequestPath(string $requestPath): static
    {
        $this->requestPath = $requestPath;
        return $this;
    }

    /**
     * The path that matched no route (`/x/`).
     */
    public function getRequestPath(): string
    {
        return $this->requestPath;
    }
}

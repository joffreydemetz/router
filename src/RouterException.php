<?php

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

    /**
     * @return $this
     */
    public function setRequestUri(string $requestUri): self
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

    /**
     * @return $this
     */
    public function setRequestPath(string $requestPath): self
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

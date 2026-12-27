<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router\Generator;

use function Symfony\Component\String\u;

/**
 * One route to generate: URL, name (camelCase), title (humanised), defaults (vars),
 * options, methods; toArray() is its symfony/routing YAML entry.
 */
class Route
{
    private string $url;
    private string $name;
    private string $title;
    private bool $json = false;
    /** @var array<string, mixed> */
    private array $vars = [];
    /** @var array<string, mixed> */
    private array $options = [];
    /** @var string[] */
    private array $methods = [];

    /**
     * @param string  $name  camel-cased (`Api Endpoint` -> `apiEndpoint`); the trimmed URL when empty
     * @param array<string, mixed>  $vars  the route defaults
     * @param bool  $json  adds `_format: json` to the defaults and requirements
     */
    public function __construct(string $url, string $name = '', array $vars = [], bool $json = false)
    {
        if ($name) {
            $name = u($name);
        } else {
            $name = u($url)->trim('/');
        }

        // UnicodeString is immutable: keep the result (the title used to stay the raw name)
        $title = $name
            ->snake()
            ->replace('_', ' ')
            ->title();

        $this->url = $url;
        $this->name = $name->camel()->toString();
        $this->title = $title->toString();
        $this->vars = $vars;
        $this->json = $json;
    }

    /**
     * Set the URL.
     */
    public function setUrl(string $url): static
    {
        $this->url = $url;
        return $this;
    }

    /**
     * The camelCase name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * The title, humanised from the name (`Example route`).
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * The URL.
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * Make the route JSON, or not.
     */
    public function withJson(bool $json = true): static
    {
        $this->json = $json;
        return $this;
    }

    /**
     * Whether the route is JSON.
     */
    public function isJson(): bool
    {
        return $this->json;
    }

    /**
     * The defaults.
     *
     * @return array<string, mixed>
     */
    public function getVars(): array
    {
        return $this->vars;
    }

    /**
     * Set defaults (merged).
     *
     * @param array<string, mixed>  $vars
     */
    public function setVars(array $vars): static
    {
        foreach ($vars as $key => $value) {
            $this->setVar((string) $key, $value);
        }
        return $this;
    }

    /**
     * Set one default; null leaves it out of toArray().
     */
    public function setVar(string $key, mixed $value): static
    {
        $this->vars[$key] = $value;
        return $this;
    }

    /**
     * One default, or null.
     */
    public function getVar(string $key): mixed
    {
        return $this->vars[$key] ?? null;
    }

    /**
     * Set options (merged).
     *
     * @param array<string, mixed>  $options
     */
    public function setOptions(array $options): static
    {
        foreach ($options as $key => $value) {
            $this->setOption((string) $key, $value);
        }
        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Set one option; null leaves it out of toArray().
     */
    public function setOption(string $key, mixed $value): static
    {
        $this->options[$key] = $value;
        return $this;
    }

    /**
     * One option, or null.
     */
    public function getOption(string $key): mixed
    {
        return $this->options[$key] ?? null;
    }

    /**
     * The HTTP methods; none means any.
     *
     * @param string[]  $methods
     */
    public function setMethods(array $methods): static
    {
        $this->methods = $methods;
        return $this;
    }

    /**
     * @return string[]
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    /**
     * `[name, title, json, toArray()]`.
     *
     * @return array{0: string, 1: string, 2: bool, 3: array<string, mixed>}
     */
    public function export(): array
    {
        return [
            $this->getName(),
            $this->getTitle(),
            $this->isJson(),
            $this->toArray(),
        ];
    }

    /**
     * The symfony/routing YAML entry: `path`, then `defaults`, `methods`, `requirements`,
     * `options` when not empty.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $route = [
            'path' => $this->url,
            'defaults' => [],
            'methods' => [],
            'requirements' => [],
            'options' => [],
        ];

        foreach ($this->vars as $key => $value) {
            if (null === $value) {
                continue;
            }
            $route['defaults'][$key] = $value;
        }

        foreach ($this->options as $key => $value) {
            if (null === $value) {
                continue;
            }
            $route['options'][$key] = $value;
        }

        if (true === $this->json) {
            $route['defaults']['_format'] = 'json';
            $route['requirements']['_format'] = 'json';
        }

        if ($this->methods) {
            $route['methods'] = $this->methods;
        }

        if (empty($route['defaults'])) {
            unset($route['defaults']);
        }

        if (empty($route['requirements'])) {
            unset($route['requirements']);
        }

        if (empty($route['methods'])) {
            unset($route['methods']);
        }

        if (empty($route['options'])) {
            unset($route['options']);
        }

        return $route;
    }
}

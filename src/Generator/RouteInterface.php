<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router\Generator;

/**
 * What Routes reads of a route to key it; Routes takes Route objects only.
 */
interface RouteInterface
{
    public function getUrl(): string;
    public function getName(): string;
}

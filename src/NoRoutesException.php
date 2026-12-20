<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Router;

use JDZ\Router\RouterException;

/**
 * Not thrown by the package (kept for applications that throw it).
 */
class NoRoutesException extends RouterException {}

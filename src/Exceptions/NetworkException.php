<?php

declare(strict_types=1);

namespace XposedOrNot\Exceptions;

/**
 * Thrown when a network-level error occurs (connection timeout, DNS failure, etc.).
 */
class NetworkException extends XposedOrNotException
{
}

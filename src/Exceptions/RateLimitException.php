<?php

declare(strict_types=1);

namespace XposedOrNot\Exceptions;

/**
 * Thrown when the API rate limit is exceeded (HTTP 429).
 */
class RateLimitException extends XposedOrNotException
{
}

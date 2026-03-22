<?php

declare(strict_types=1);

namespace XposedOrNot\Exceptions;

/**
 * Thrown when the API returns an unexpected error response.
 */
class ApiException extends XposedOrNotException
{
    /**
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @param string $responseBody Raw response body
     */
    public function __construct(
        string $message,
        int $statusCode = 0,
        public readonly string $responseBody = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}

<?php

declare(strict_types=1);

namespace XposedOrNot;

use XposedOrNot\Exceptions\ValidationException;

/**
 * Configuration for the XposedOrNot API client.
 */
class Configuration
{
    public const DEFAULT_FREE_BASE_URL = 'https://api.xposedornot.com';
    public const DEFAULT_PLUS_BASE_URL = 'https://plus-api.xposedornot.com';
    public const DEFAULT_PASSWORD_BASE_URL = 'https://passwords.xposedornot.com/api';
    public const DEFAULT_TIMEOUT = 30;
    public const DEFAULT_MAX_RETRIES = 3;

    /**
     * @param string $baseUrl Base URL for the free API
     * @param string $plusBaseUrl Base URL for the Plus (commercial) API
     * @param string $passwordBaseUrl Base URL for the password API
     * @param int $timeout Request timeout in seconds
     * @param int $maxRetries Maximum number of retries on 429 responses
     * @param string|null $apiKey API key for Plus API access
     * @param array<string, string> $headers Custom headers to include in requests
     * @param bool $allowInsecure Allow non-HTTPS base URLs (for testing only)
     */
    public function __construct(
        public readonly string $baseUrl = self::DEFAULT_FREE_BASE_URL,
        public readonly string $plusBaseUrl = self::DEFAULT_PLUS_BASE_URL,
        public readonly string $passwordBaseUrl = self::DEFAULT_PASSWORD_BASE_URL,
        public readonly int $timeout = self::DEFAULT_TIMEOUT,
        public readonly int $maxRetries = self::DEFAULT_MAX_RETRIES,
        public readonly ?string $apiKey = null,
        public readonly array $headers = [],
        bool $allowInsecure = false,
    ) {
        if (!$allowInsecure) {
            foreach (['baseUrl' => $this->baseUrl, 'plusBaseUrl' => $this->plusBaseUrl, 'passwordBaseUrl' => $this->passwordBaseUrl] as $name => $url) {
                if (!str_starts_with($url, 'https://')) {
                    throw new ValidationException("$name must use HTTPS scheme");
                }
            }
        }
    }

    /**
     * Check whether an API key is configured.
     */
    public function hasApiKey(): bool
    {
        return $this->apiKey !== null && $this->apiKey !== '';
    }
}

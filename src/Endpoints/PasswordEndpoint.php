<?php

declare(strict_types=1);

namespace XposedOrNot\Endpoints;

use XposedOrNot\Configuration;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\PasswordCheckResponse;
use XposedOrNot\Utils\Helpers;

/**
 * Endpoint methods for password exposure checks.
 */
class PasswordEndpoint
{
    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly Configuration $config,
    ) {
    }

    /**
     * Check if a password has been exposed in known breaches.
     *
     * The password is hashed locally using Keccak-512 and only the first
     * 10 hex characters of the hash are sent to the API (k-anonymity).
     *
     * @param string $password The password to check.
     */
    public function checkPassword(string $password): PasswordCheckResponse
    {
        $hashPrefix = Helpers::hashPassword($password);

        $url = rtrim($this->config->passwordBaseUrl, '/') . '/v1/pass/anon/' . $hashPrefix;

        $rateLimited = !$this->config->hasApiKey();

        $data = $this->httpClient->get(
            url: $url,
            rateLimited: $rateLimited,
        );

        return PasswordCheckResponse::fromArray($data);
    }
}

<?php

declare(strict_types=1);

namespace XposedOrNot;

use XposedOrNot\Endpoints\BreachesEndpoint;
use XposedOrNot\Endpoints\EmailEndpoint;
use XposedOrNot\Endpoints\PasswordEndpoint;
use XposedOrNot\Models\BreachAnalyticsResponse;
use XposedOrNot\Models\BreachInfo;
use XposedOrNot\Models\EmailBreachDetailedResponse;
use XposedOrNot\Models\EmailBreachResponse;
use XposedOrNot\Models\PasswordCheckResponse;

/**
 * Main client for the XposedOrNot API.
 *
 * Provides methods to check email breaches, list known breaches,
 * retrieve breach analytics, and check password exposure.
 *
 * @example
 * ```php
 * // Free API usage
 * $client = new XposedOrNot();
 * $result = $client->checkEmail('user@example.com');
 *
 * // Plus API usage
 * $client = new XposedOrNot(new Configuration(apiKey: 'your-api-key'));
 * $result = $client->checkEmail('user@example.com');
 * ```
 */
class XposedOrNot
{
    private readonly EmailEndpoint $emailEndpoint;
    private readonly BreachesEndpoint $breachesEndpoint;
    private readonly PasswordEndpoint $passwordEndpoint;
    private readonly Configuration $config;
    private readonly HttpClient $httpClient;

    /**
     * @param Configuration|null $config Client configuration. Uses defaults if null.
     * @param HttpClient|null $httpClient Custom HTTP client (useful for testing).
     */
    public function __construct(
        ?Configuration $config = null,
        ?HttpClient $httpClient = null,
    ) {
        $this->config = $config ?? new Configuration();
        $this->httpClient = $httpClient ?? new HttpClient($this->config);

        $this->emailEndpoint = new EmailEndpoint($this->httpClient, $this->config);
        $this->breachesEndpoint = new BreachesEndpoint($this->httpClient, $this->config);
        $this->passwordEndpoint = new PasswordEndpoint($this->httpClient, $this->config);
    }

    /**
     * Check if an email address has been exposed in data breaches.
     *
     * Uses the free API when no API key is configured.
     * Uses the Plus API with detailed results when an API key is set.
     *
     * @param string $email The email address to check.
     * @return EmailBreachResponse|EmailBreachDetailedResponse
     */
    public function checkEmail(string $email): EmailBreachResponse|EmailBreachDetailedResponse
    {
        return $this->emailEndpoint->checkEmail($email);
    }

    /**
     * Get a list of known data breaches, optionally filtered by domain.
     *
     * @param string|null $domain Filter by domain name.
     * @return BreachInfo[]
     */
    public function getBreaches(?string $domain = null): array
    {
        return $this->breachesEndpoint->getBreaches($domain);
    }

    /**
     * Get detailed breach analytics for an email address.
     *
     * @param string $email The email address to analyse.
     */
    public function breachAnalytics(string $email): BreachAnalyticsResponse
    {
        return $this->emailEndpoint->breachAnalytics($email);
    }

    /**
     * Check if a password has been exposed in known data breaches.
     *
     * The password is hashed locally using Keccak-512 and only a prefix
     * of the hash is sent to the API for privacy (k-anonymity).
     *
     * @param string $password The password to check.
     */
    public function checkPassword(string $password): PasswordCheckResponse
    {
        return $this->passwordEndpoint->checkPassword($password);
    }

    /**
     * Get the current configuration.
     */
    public function getConfig(): Configuration
    {
        return $this->config;
    }
}

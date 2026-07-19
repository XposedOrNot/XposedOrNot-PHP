<?php

declare(strict_types=1);

namespace XposedOrNot\Endpoints;

use XposedOrNot\Configuration;
use XposedOrNot\Exceptions\NotFoundException;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\BreachAnalyticsResponse;
use XposedOrNot\Models\EmailBreachDetailedResponse;
use XposedOrNot\Models\EmailBreachResponse;
use XposedOrNot\Utils\Helpers;

/**
 * Endpoint methods for email-related API operations.
 */
class EmailEndpoint
{
    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly Configuration $config,
    ) {
    }

    /**
     * Check if an email has been exposed in data breaches.
     *
     * Uses the free API when no API key is configured.
     * Uses the Plus API (detailed) when an API key is present.
     *
     * @param string $email The email address to check.
     * @param bool $includeDetails Request detailed breach information from the
     *     free API. Ignored when an API key is set (the Plus API is always
     *     queried with detailed results).
     * @return EmailBreachResponse|EmailBreachDetailedResponse
     */
    public function checkEmail(string $email, bool $includeDetails = false): EmailBreachResponse|EmailBreachDetailedResponse
    {
        $email = Helpers::validateEmail($email);

        if ($this->config->hasApiKey()) {
            return $this->checkEmailDetailed($email);
        }

        return $this->checkEmailFree($email, $includeDetails);
    }

    /**
     * Get breach analytics for an email address.
     *
     * @param string $email The email address to analyse.
     * @param string|null $token Optional token for accessing sensitive breach data.
     */
    public function breachAnalytics(string $email, ?string $token = null): BreachAnalyticsResponse
    {
        $email = Helpers::validateEmail($email);

        $url = rtrim($this->config->baseUrl, '/') . '/v1/breach-analytics';

        $query = ['email' => $email];
        if ($token !== null && $token !== '') {
            $query['token'] = $token;
        }

        $rateLimited = !$this->config->hasApiKey();

        $data = $this->httpClient->get(
            url: $url,
            query: $query,
            rateLimited: $rateLimited,
        );

        return BreachAnalyticsResponse::fromArray($data);
    }

    /**
     * Free API email check.
     */
    private function checkEmailFree(string $email, bool $includeDetails = false): EmailBreachResponse
    {
        $url = rtrim($this->config->baseUrl, '/') . '/v1/check-email/' . urlencode($email);

        try {
            $data = $this->httpClient->get(
                url: $url,
                query: $includeDetails ? ['include_details' => 'true'] : [],
                rateLimited: true,
            );

            return EmailBreachResponse::fromArray($data);
        } catch (NotFoundException) {
            // 404 means email not found in any breaches — valid result
            return EmailBreachResponse::fromArray([]);
        }
    }

    /**
     * Plus API detailed email check.
     */
    private function checkEmailDetailed(string $email): EmailBreachDetailedResponse
    {
        $url = rtrim($this->config->plusBaseUrl, '/') . '/v3/check-email/' . urlencode($email);

        $data = $this->httpClient->get(
            url: $url,
            query: ['detailed' => 'true'],
            rateLimited: false,
            extraHeaders: ['x-api-key' => $this->config->apiKey ?? ''],
        );

        return EmailBreachDetailedResponse::fromArray($data);
    }
}

<?php

declare(strict_types=1);

namespace XposedOrNot\Endpoints;

use XposedOrNot\Configuration;
use XposedOrNot\Exceptions\AuthenticationException;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\BreachInfo;
use XposedOrNot\Models\DomainBreachesResponse;

/**
 * Endpoint methods for breach listing operations.
 */
class BreachesEndpoint
{
    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly Configuration $config,
    ) {
    }

    /**
     * Get a list of known breaches, optionally filtered by domain or breach ID.
     *
     * @param string|null $domain Filter breaches by domain name.
     * @param string|null $breachId Fetch a specific breach by ID.
     * @return BreachInfo[]
     */
    public function getBreaches(?string $domain = null, ?string $breachId = null): array
    {
        $url = rtrim($this->config->baseUrl, '/') . '/v1/breaches';

        $query = [];
        if ($domain !== null && $domain !== '') {
            $query['domain'] = $domain;
        }
        if ($breachId !== null && $breachId !== '') {
            $query['breach_id'] = $breachId;
        }

        $rateLimited = !$this->config->hasApiKey();

        $data = $this->httpClient->get(
            url: $url,
            query: $query,
            rateLimited: $rateLimited,
        );

        $results = [];
        $breaches = $data['exposedBreaches'] ?? [];

        foreach ($breaches as $item) {
            $results[] = BreachInfo::fromArray($item);
        }

        return $results;
    }

    /**
     * Get breach information for domains verified against the API key.
     *
     * Requires an API key with domains verified at the CXO dashboard,
     * https://xposedornot.com/dashboard.
     *
     * @throws AuthenticationException If no API key is configured or the key is invalid.
     */
    public function getDomainBreaches(): DomainBreachesResponse
    {
        if (!$this->config->hasApiKey()) {
            throw new AuthenticationException(
                'An API key is required for domain breach monitoring. '
                . 'Verify your domains at https://xposedornot.com/dashboard',
            );
        }

        $url = rtrim($this->config->baseUrl, '/') . '/v1/domain-breaches';

        $data = $this->httpClient->post(
            url: $url,
            rateLimited: false,
            extraHeaders: ['x-api-key' => $this->config->apiKey ?? ''],
        );

        return DomainBreachesResponse::fromArray($data);
    }
}

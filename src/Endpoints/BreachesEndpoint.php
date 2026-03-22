<?php

declare(strict_types=1);

namespace XposedOrNot\Endpoints;

use XposedOrNot\Configuration;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\BreachInfo;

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
     * Get a list of known breaches, optionally filtered by domain.
     *
     * @param string|null $domain Filter breaches by domain name.
     * @return BreachInfo[]
     */
    public function getBreaches(?string $domain = null): array
    {
        $url = rtrim($this->config->baseUrl, '/') . '/v1/breaches';

        $query = [];
        if ($domain !== null && $domain !== '') {
            $query['domain'] = $domain;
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
}

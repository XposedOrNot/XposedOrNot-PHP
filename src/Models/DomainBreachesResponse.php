<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Response from the domain-breaches endpoint.
 *
 * Contains breach metrics and statistics for domains verified
 * against the API key.
 */
class DomainBreachesResponse
{
    /**
     * @param string $status Response status ('success' or 'error').
     * @param DomainBreachDetail[] $breachesDetails Exposed email records across the verified domains.
     * @param array<string, mixed> $yearlyMetrics Breach counts by year.
     * @param array<string, mixed> $domainSummary Summary of breaches by domain.
     * @param array<string, mixed> $breachSummary Summary of all breaches.
     * @param array<string, mixed> $top10Breaches Top 10 largest breaches affecting the domains.
     * @param array<string, mixed> $detailedBreachInfo Detailed information about each breach.
     */
    public function __construct(
        public readonly string $status,
        public readonly array $breachesDetails,
        public readonly array $yearlyMetrics,
        public readonly array $domainSummary,
        public readonly array $breachSummary,
        public readonly array $top10Breaches,
        public readonly array $detailedBreachInfo,
    ) {
    }

    /**
     * Create from the raw API response array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $metrics = (array) ($data['metrics'] ?? []);

        $breachesDetails = [];
        foreach ((array) ($metrics['Breaches_Details'] ?? []) as $item) {
            if (is_array($item)) {
                $breachesDetails[] = DomainBreachDetail::fromArray($item);
            }
        }

        return new self(
            status: (string) ($data['status'] ?? ''),
            breachesDetails: $breachesDetails,
            yearlyMetrics: (array) ($metrics['Yearly_Metrics'] ?? []),
            domainSummary: (array) ($metrics['Domain_Summary'] ?? []),
            breachSummary: (array) ($metrics['Breach_Summary'] ?? []),
            top10Breaches: (array) ($metrics['Top10_Breaches'] ?? []),
            detailedBreachInfo: (array) ($metrics['Detailed_Breach_Info'] ?? []),
        );
    }
}

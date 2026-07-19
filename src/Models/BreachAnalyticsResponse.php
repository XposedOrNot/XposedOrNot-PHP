<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Response from the breach analytics endpoint.
 */
class BreachAnalyticsResponse
{
    /**
     * @param BreachDetails $exposedBreaches Detailed breach information.
     * @param array<string, mixed> $breachesSummary Summary of breaches.
     * @param BreachMetrics $breachMetrics Metrics about the breaches.
     * @param array<string, mixed> $pastesSummary Summary of paste exposures.
     * @param array<int, mixed> $exposedPastes List of paste exposures.
     * @param string[] $breachNames Names of breaches the email was found in.
     * @param int $breachesCount Total number of breaches.
     * @param int $exposuresCount Total number of exposures.
     * @param string $firstBreach Date of first breach.
     * @param int $pastesCount Total number of paste exposures.
     */
    public function __construct(
        public readonly BreachDetails $exposedBreaches,
        public readonly array $breachesSummary,
        public readonly BreachMetrics $breachMetrics,
        public readonly array $pastesSummary,
        public readonly array $exposedPastes,
        public readonly array $breachNames = [],
        public readonly int $breachesCount = 0,
        public readonly int $exposuresCount = 0,
        public readonly string $firstBreach = '',
        public readonly int $pastesCount = 0,
    ) {
    }

    /**
     * Create from the raw API response array.
     *
     * The API returns BreachesSummary.site as a semicolon-separated string
     * of breach names; older responses may return a numeric count instead.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $breachesSummary = (array) ($data['BreachesSummary'] ?? []);
        $exposedBreaches = BreachDetails::fromArray($data['ExposedBreaches'] ?? []);
        $pastesSummary = (array) ($data['PastesSummary'] ?? []);

        $site = $breachesSummary['site'] ?? '';
        if (is_string($site)) {
            $breachNames = array_values(array_filter(explode(';', $site)));
            $breachesCount = count($breachNames);
        } else {
            $breachNames = [];
            $breachesCount = (int) $site;
        }

        return new self(
            exposedBreaches: $exposedBreaches,
            breachesSummary: $breachesSummary,
            breachMetrics: BreachMetrics::fromArray((array) ($data['BreachMetrics'] ?? [])),
            pastesSummary: $pastesSummary,
            exposedPastes: (array) ($data['ExposedPastes'] ?? []),
            breachNames: $breachNames,
            breachesCount: $breachesCount,
            exposuresCount: (int) ($breachesSummary['exposures'] ?? count($exposedBreaches->breaches)),
            firstBreach: (string) ($breachesSummary['first_breach'] ?? ''),
            pastesCount: (int) ($pastesSummary['cnt'] ?? 0),
        );
    }
}

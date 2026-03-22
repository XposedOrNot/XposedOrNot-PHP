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
     */
    public function __construct(
        public readonly BreachDetails $exposedBreaches,
        public readonly array $breachesSummary,
        public readonly BreachMetrics $breachMetrics,
        public readonly array $pastesSummary,
        public readonly array $exposedPastes,
    ) {
    }

    /**
     * Create from the raw API response array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            exposedBreaches: BreachDetails::fromArray($data['ExposedBreaches'] ?? []),
            breachesSummary: (array) ($data['BreachesSummary'] ?? []),
            breachMetrics: BreachMetrics::fromArray((array) ($data['BreachMetrics'] ?? [])),
            pastesSummary: (array) ($data['PastesSummary'] ?? []),
            exposedPastes: (array) ($data['ExposedPastes'] ?? []),
        );
    }
}

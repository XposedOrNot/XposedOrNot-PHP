<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Represents a breach entry from the breaches listing endpoint.
 */
class BreachInfo
{
    public function __construct(
        public readonly string $breachId,
        public readonly string $breachedDate,
        public readonly string $domain,
        public readonly string $industry,
        /** @var string[]|string */
        public readonly array|string $exposedData,
        public readonly int $exposedRecords,
        public readonly bool $verified,
    ) {
    }

    /**
     * Create from an associative array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            breachId: (string) ($data['breachID'] ?? ''),
            breachedDate: (string) ($data['breachedDate'] ?? ''),
            domain: (string) ($data['domain'] ?? ''),
            industry: (string) ($data['industry'] ?? ''),
            exposedData: $data['exposedData'] ?? '',
            exposedRecords: (int) ($data['exposedRecords'] ?? 0),
            verified: (bool) ($data['verified'] ?? false),
        );
    }
}

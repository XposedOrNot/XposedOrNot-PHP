<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Represents a breach entry from the Plus API email check.
 */
class Breach
{
    public function __construct(
        public readonly string $breachId,
        public readonly string $breachedDate,
        public readonly string $logo,
        public readonly string $passwordRisk,
        public readonly string $searchable,
        public readonly string $xposedData,
        public readonly int $xposedRecords,
        public readonly string $xposureDesc,
        public readonly string $domain,
    ) {
    }

    /**
     * Create a Breach from an associative array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            breachId: (string) ($data['breach_id'] ?? $data['breach'] ?? ''),
            breachedDate: (string) ($data['breached_date'] ?? ''),
            logo: (string) ($data['logo'] ?? ''),
            passwordRisk: (string) ($data['password_risk'] ?? ''),
            searchable: (string) ($data['searchable'] ?? ''),
            xposedData: (string) ($data['xposed_data'] ?? ''),
            xposedRecords: (int) ($data['xposed_records'] ?? 0),
            xposureDesc: (string) ($data['xposure_desc'] ?? ''),
            domain: (string) ($data['domain'] ?? ''),
        );
    }
}

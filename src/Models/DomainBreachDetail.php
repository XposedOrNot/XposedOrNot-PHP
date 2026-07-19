<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * A single exposed email record from the domain-breaches endpoint.
 */
class DomainBreachDetail
{
    /**
     * @param string $email Email address exposed in the breach.
     * @param string $domain Verified domain the email belongs to.
     * @param string $breach Name of the breach the email was found in.
     */
    public function __construct(
        public readonly string $email,
        public readonly string $domain,
        public readonly string $breach,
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
            email: (string) ($data['email'] ?? ''),
            domain: (string) ($data['domain'] ?? ''),
            breach: (string) ($data['breach'] ?? ''),
        );
    }
}

<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Response from the Plus API detailed email breach check endpoint.
 */
class EmailBreachDetailedResponse
{
    /**
     * @param string $status Response status (e.g. "success").
     * @param string $email The email address checked.
     * @param Breach[] $breaches List of detailed breach records.
     */
    public function __construct(
        public readonly string $status,
        public readonly string $email,
        public readonly array $breaches,
    ) {
    }

    /**
     * Create from the raw API response array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $breaches = [];

        if (isset($data['breaches']) && is_array($data['breaches'])) {
            foreach ($data['breaches'] as $item) {
                $breaches[] = Breach::fromArray($item);
            }
        }

        return new self(
            status: (string) ($data['status'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            breaches: $breaches,
        );
    }
}

<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Response from the free email breach check endpoint.
 */
class EmailBreachResponse
{
    /**
     * @param string[] $breaches List of breach names the email was found in.
     * @param string $email The email address that was checked.
     * @param string $status Response status ('success' or 'error').
     */
    public function __construct(
        public readonly array $breaches,
        public readonly string $email = '',
        public readonly string $status = '',
    ) {
    }

    /**
     * Create from the raw API response array.
     *
     * The API returns breaches as a nested list; older responses may use
     * a flat list. Both shapes are flattened into a list of breach names.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $breaches = [];

        if (isset($data['breaches']) && is_array($data['breaches'])) {
            foreach ($data['breaches'] as $group) {
                if (is_array($group)) {
                    $breaches = array_merge($breaches, $group);
                } else {
                    $breaches[] = (string) $group;
                }
            }
        }

        return new self(
            breaches: $breaches,
            email: (string) ($data['email'] ?? ''),
            status: (string) ($data['status'] ?? ''),
        );
    }
}

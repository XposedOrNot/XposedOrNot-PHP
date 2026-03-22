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
     */
    public function __construct(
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
            // The free API returns {"breaches": [["breach1","breach2"]]}
            foreach ($data['breaches'] as $group) {
                if (is_array($group)) {
                    $breaches = array_merge($breaches, $group);
                } else {
                    $breaches[] = (string) $group;
                }
            }
        }

        return new self(breaches: $breaches);
    }
}

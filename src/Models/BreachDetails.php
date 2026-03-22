<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Represents breach detail entries from breach analytics.
 */
class BreachDetails
{
    /**
     * @param array<int, array<string, mixed>> $breaches Raw breach detail entries.
     */
    public function __construct(
        public readonly array $breaches,
    ) {
    }

    /**
     * Create from the raw API response.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $breaches = $data['breaches_details'] ?? [];

        return new self(breaches: is_array($breaches) ? $breaches : []);
    }
}

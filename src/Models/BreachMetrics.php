<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Represents breach metrics from breach analytics.
 */
class BreachMetrics
{
    /**
     * @param array<string, mixed> $metrics Raw metrics data.
     */
    public function __construct(
        public readonly array $metrics,
    ) {
    }

    /**
     * Create from an associative array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(metrics: $data);
    }
}

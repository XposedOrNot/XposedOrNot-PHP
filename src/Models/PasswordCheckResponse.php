<?php

declare(strict_types=1);

namespace XposedOrNot\Models;

/**
 * Response from the password exposure check endpoint.
 */
class PasswordCheckResponse
{
    /**
     * @param string $anon The anonymised hash match.
     * @param string $char Character composition breakdown (e.g. "D:3;A:8;S:0;L:11").
     * @param int $count Number of times the password was found in breaches.
     */
    public function __construct(
        public readonly string $anon,
        public readonly string $char,
        public readonly int $count,
    ) {
    }

    /**
     * Create from the raw API response array.
     *
     * @param array<string, mixed> $data
     */
    /**
     * Create a not-found response (password is clean).
     */
    public static function notFound(string $hashPrefix): self
    {
        return new self(anon: $hashPrefix, char: '', count: 0);
    }

    /**
     * Create from the raw API response array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $inner = $data['SearchPassAnon'] ?? $data;

        return new self(
            anon: (string) ($inner['anon'] ?? ''),
            char: (string) ($inner['char'] ?? ''),
            count: (int) ($inner['count'] ?? 0),
        );
    }
}

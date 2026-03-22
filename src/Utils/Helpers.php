<?php

declare(strict_types=1);

namespace XposedOrNot\Utils;

use kornrunner\Keccak;
use XposedOrNot\Exceptions\ValidationException;

/**
 * Utility helpers for email validation and password hashing.
 */
class Helpers
{
    /**
     * Validate an email address.
     *
     * @throws ValidationException If the email is invalid.
     */
    public static function validateEmail(string $email): string
    {
        $email = trim($email);

        if ($email === '') {
            throw new ValidationException('Email address cannot be empty.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException("Invalid email address format");
        }

        return strtolower($email);
    }

    /**
     * Hash a password using original Keccak-512 and return the first 10 hex characters.
     *
     * Uses the original Keccak-512 algorithm (NOT SHA3-512 / FIPS 202).
     *
     * @throws ValidationException If the password is empty.
     */
    public static function hashPassword(string $password): string
    {
        if ($password === '') {
            throw new ValidationException('Password cannot be empty.');
        }

        $hash = Keccak::hash($password, 512);

        return substr($hash, 0, 10);
    }
}

<?php

declare(strict_types=1);

namespace XposedOrNot\Tests\Utils;

use PHPUnit\Framework\TestCase;
use XposedOrNot\Exceptions\ValidationException;
use XposedOrNot\Utils\Helpers;

class HelpersTest extends TestCase
{
    public function testValidateEmailWithValidEmail(): void
    {
        $result = Helpers::validateEmail('User@Example.COM');
        $this->assertSame('user@example.com', $result);
    }

    public function testValidateEmailTrimsWhitespace(): void
    {
        $result = Helpers::validateEmail('  user@example.com  ');
        $this->assertSame('user@example.com', $result);
    }

    public function testValidateEmailThrowsOnEmpty(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cannot be empty');
        Helpers::validateEmail('');
    }

    public function testValidateEmailThrowsOnInvalid(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid email address format');
        Helpers::validateEmail('not-an-email');
    }

    public function testHashPasswordReturnsFirst10Chars(): void
    {
        $hash = Helpers::hashPassword('password123');
        $this->assertSame(10, strlen($hash));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{10}$/', $hash);
    }

    public function testHashPasswordIsDeterministic(): void
    {
        $hash1 = Helpers::hashPassword('test');
        $hash2 = Helpers::hashPassword('test');
        $this->assertSame($hash1, $hash2);
    }

    public function testHashPasswordDiffersForDifferentInputs(): void
    {
        $hash1 = Helpers::hashPassword('password1');
        $hash2 = Helpers::hashPassword('password2');
        $this->assertNotSame($hash1, $hash2);
    }

    public function testHashPasswordThrowsOnEmpty(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cannot be empty');
        Helpers::hashPassword('');
    }
}

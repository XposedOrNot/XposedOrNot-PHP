<?php

declare(strict_types=1);

namespace XposedOrNot\Tests;

use PHPUnit\Framework\TestCase;
use XposedOrNot\Configuration;
use XposedOrNot\XposedOrNot;

class ClientTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $client = new XposedOrNot();
        $config = $client->getConfig();

        $this->assertSame(Configuration::DEFAULT_FREE_BASE_URL, $config->baseUrl);
        $this->assertSame(Configuration::DEFAULT_PLUS_BASE_URL, $config->plusBaseUrl);
        $this->assertSame(Configuration::DEFAULT_PASSWORD_BASE_URL, $config->passwordBaseUrl);
        $this->assertSame(Configuration::DEFAULT_TIMEOUT, $config->timeout);
        $this->assertSame(Configuration::DEFAULT_MAX_RETRIES, $config->maxRetries);
        $this->assertNull($config->apiKey);
        $this->assertFalse($config->hasApiKey());
    }

    public function testCustomConfiguration(): void
    {
        $config = new Configuration(
            baseUrl: 'https://custom.api.com',
            timeout: 60,
            maxRetries: 5,
            apiKey: 'test-key-123',
            headers: ['X-Custom' => 'value'],
        );

        $client = new XposedOrNot($config);

        $this->assertSame('https://custom.api.com', $client->getConfig()->baseUrl);
        $this->assertSame(60, $client->getConfig()->timeout);
        $this->assertSame(5, $client->getConfig()->maxRetries);
        $this->assertSame('test-key-123', $client->getConfig()->apiKey);
        $this->assertTrue($client->getConfig()->hasApiKey());
        $this->assertSame(['X-Custom' => 'value'], $client->getConfig()->headers);
    }

    public function testHasApiKeyReturnsFalseForEmptyString(): void
    {
        $config = new Configuration(apiKey: '');
        $this->assertFalse($config->hasApiKey());
    }

    public function testHasApiKeyReturnsTrueForValidKey(): void
    {
        $config = new Configuration(apiKey: 'my-key');
        $this->assertTrue($config->hasApiKey());
    }
}

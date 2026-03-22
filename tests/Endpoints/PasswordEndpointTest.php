<?php

declare(strict_types=1);

namespace XposedOrNot\Tests\Endpoints;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use XposedOrNot\Configuration;
use XposedOrNot\Exceptions\ValidationException;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\PasswordCheckResponse;
use XposedOrNot\XposedOrNot;

class PasswordEndpointTest extends TestCase
{
    private function createClientWithMock(MockHandler $mock, ?Configuration $config = null): XposedOrNot
    {
        $handlerStack = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $handlerStack]);
        $config = $config ?? new Configuration();
        $httpClient = new HttpClient($config, $guzzle);

        return new XposedOrNot($config, $httpClient);
    }

    public function testCheckPassword(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'SearchPassAnon' => [
                    'anon' => 'ab1234cdef',
                    'char' => 'D:3;A:8;S:0;L:11',
                    'count' => '62703',
                ],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->checkPassword('password123');

        $this->assertInstanceOf(PasswordCheckResponse::class, $result);
        $this->assertSame('ab1234cdef', $result->anon);
        $this->assertSame('D:3;A:8;S:0;L:11', $result->char);
        $this->assertSame(62703, $result->count);
    }

    public function testCheckPasswordThrowsOnEmpty(): void
    {
        $mock = new MockHandler([]);
        $client = $this->createClientWithMock($mock);

        $this->expectException(ValidationException::class);
        $client->checkPassword('');
    }

    public function testCheckPasswordSendsHashPrefix(): void
    {
        $history = [];
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'SearchPassAnon' => [
                    'anon' => 'test',
                    'char' => 'D:0;A:4;S:0;L:4',
                    'count' => '100',
                ],
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $handlerStack->push(\GuzzleHttp\Middleware::history($history));

        $guzzle = new Client(['handler' => $handlerStack]);
        $config = new Configuration();
        $httpClient = new HttpClient($config, $guzzle);
        $client = new XposedOrNot($config, $httpClient);

        $client->checkPassword('test');

        $this->assertCount(1, $history);
        $uri = (string) $history[0]['request']->getUri();
        // The URL should end with /v1/pass/anon/ followed by exactly 10 hex chars
        $this->assertMatchesRegularExpression('#/v1/pass/anon/[a-f0-9]{10}$#', $uri);
    }
}

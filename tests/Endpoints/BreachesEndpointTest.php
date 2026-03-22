<?php

declare(strict_types=1);

namespace XposedOrNot\Tests\Endpoints;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use XposedOrNot\Configuration;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\BreachInfo;
use XposedOrNot\XposedOrNot;

class BreachesEndpointTest extends TestCase
{
    private function createClientWithMock(MockHandler $mock, ?Configuration $config = null): XposedOrNot
    {
        $handlerStack = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $handlerStack]);
        $config = $config ?? new Configuration();
        $httpClient = new HttpClient($config, $guzzle);

        return new XposedOrNot($config, $httpClient);
    }

    public function testGetBreaches(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'exposedBreaches' => [
                    [
                        'breachID' => 'Adobe',
                        'breachedDate' => '2013-10-04',
                        'domain' => 'adobe.com',
                        'industry' => 'Technology',
                        'exposedData' => 'Emails, Passwords',
                        'exposedRecords' => 153000000,
                        'verified' => true,
                    ],
                    [
                        'breachID' => 'LinkedIn',
                        'breachedDate' => '2012-05-05',
                        'domain' => 'linkedin.com',
                        'industry' => 'Social',
                        'exposedData' => 'Emails, Passwords',
                        'exposedRecords' => 164611595,
                        'verified' => true,
                    ],
                ],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $results = $client->getBreaches();

        $this->assertCount(2, $results);
        $this->assertInstanceOf(BreachInfo::class, $results[0]);
        $this->assertSame('Adobe', $results[0]->breachId);
        $this->assertSame('adobe.com', $results[0]->domain);
        $this->assertSame(153000000, $results[0]->exposedRecords);
        $this->assertTrue($results[0]->verified);
        $this->assertSame('LinkedIn', $results[1]->breachId);
    }

    public function testGetBreachesWithDomainFilter(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'exposedBreaches' => [
                    [
                        'breachID' => 'Adobe',
                        'breachedDate' => '2013-10-04',
                        'domain' => 'adobe.com',
                        'industry' => 'Technology',
                        'exposedData' => 'Emails',
                        'exposedRecords' => 153000000,
                        'verified' => true,
                    ],
                ],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $results = $client->getBreaches('adobe.com');

        $this->assertCount(1, $results);
        $this->assertSame('Adobe', $results[0]->breachId);
    }

    public function testGetBreachesEmptyResponse(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'exposedBreaches' => [],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $results = $client->getBreaches();

        $this->assertCount(0, $results);
    }
}

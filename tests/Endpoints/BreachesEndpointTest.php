<?php

declare(strict_types=1);

namespace XposedOrNot\Tests\Endpoints;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use XposedOrNot\Configuration;
use XposedOrNot\Exceptions\AuthenticationException;
use XposedOrNot\HttpClient;
use XposedOrNot\Models\BreachInfo;
use XposedOrNot\Models\DomainBreachesResponse;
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

    public function testGetBreachesByBreachId(): void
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
        $results = $client->getBreaches(breachId: 'Adobe');

        $this->assertCount(1, $results);
        $this->assertSame('Adobe', $results[0]->breachId);

        $lastRequest = $mock->getLastRequest();
        $this->assertNotNull($lastRequest);
        $this->assertSame('breach_id=Adobe', $lastRequest->getUri()->getQuery());
    }

    public function testGetDomainBreaches(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'status' => 'success',
                'metrics' => [
                    'Yearly_Metrics' => ['2013' => 1, '2012' => 1],
                    'Domain_Summary' => ['example.com' => 2],
                    'Breach_Summary' => ['Adobe' => 1, 'LinkedIn' => 1],
                    'Breaches_Details' => [
                        ['email' => 'alice@example.com', 'domain' => 'example.com', 'breach' => 'Adobe'],
                        ['email' => 'bob@example.com', 'domain' => 'example.com', 'breach' => 'LinkedIn'],
                    ],
                    'Top10_Breaches' => ['Adobe' => 152000000, 'LinkedIn' => 164000000],
                    'Detailed_Breach_Info' => [
                        'Adobe' => ['breached_date' => '2013-10-04', 'domain' => 'adobe.com'],
                    ],
                ],
            ])),
        ]);

        $config = new Configuration(apiKey: 'test-api-key');
        $client = $this->createClientWithMock($mock, $config);
        $result = $client->getDomainBreaches();

        $this->assertInstanceOf(DomainBreachesResponse::class, $result);
        $this->assertSame('success', $result->status);
        $this->assertSame(['2013' => 1, '2012' => 1], $result->yearlyMetrics);
        $this->assertSame(['example.com' => 2], $result->domainSummary);
        $this->assertSame(['Adobe' => 1, 'LinkedIn' => 1], $result->breachSummary);
        $this->assertSame(['Adobe' => 152000000, 'LinkedIn' => 164000000], $result->top10Breaches);
        $this->assertArrayHasKey('Adobe', $result->detailedBreachInfo);

        $this->assertCount(2, $result->breachesDetails);
        $this->assertSame('alice@example.com', $result->breachesDetails[0]->email);
        $this->assertSame('example.com', $result->breachesDetails[0]->domain);
        $this->assertSame('Adobe', $result->breachesDetails[0]->breach);

        $lastRequest = $mock->getLastRequest();
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertSame('/v1/domain-breaches', $lastRequest->getUri()->getPath());
        $this->assertSame('test-api-key', $lastRequest->getHeaderLine('x-api-key'));
    }

    public function testGetDomainBreachesWithoutApiKey(): void
    {
        $mock = new MockHandler([]);
        $client = $this->createClientWithMock($mock);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('API key is required');
        $client->getDomainBreaches();
    }

    public function testGetDomainBreachesInvalidApiKey(): void
    {
        $mock = new MockHandler([
            new Response(401, [], json_encode(['Error' => 'Unauthorized'])),
        ]);

        $config = new Configuration(apiKey: 'invalid-key');
        $client = $this->createClientWithMock($mock, $config);

        $this->expectException(AuthenticationException::class);
        $client->getDomainBreaches();
    }
}

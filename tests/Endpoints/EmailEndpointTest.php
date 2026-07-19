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
use XposedOrNot\Models\BreachAnalyticsResponse;
use XposedOrNot\Models\EmailBreachDetailedResponse;
use XposedOrNot\Models\EmailBreachResponse;
use XposedOrNot\XposedOrNot;

class EmailEndpointTest extends TestCase
{
    private function createClientWithMock(MockHandler $mock, ?Configuration $config = null): XposedOrNot
    {
        $handlerStack = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $handlerStack]);
        $config = $config ?? new Configuration();
        $httpClient = new HttpClient($config, $guzzle);

        return new XposedOrNot($config, $httpClient);
    }

    public function testCheckEmailFreeApi(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'breaches' => [['Adobe', 'LinkedIn', 'Dropbox']],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->checkEmail('test@example.com');

        $this->assertInstanceOf(EmailBreachResponse::class, $result);
        $this->assertCount(3, $result->breaches);
        $this->assertSame('Adobe', $result->breaches[0]);
        $this->assertSame('LinkedIn', $result->breaches[1]);
        $this->assertSame('Dropbox', $result->breaches[2]);
    }

    public function testCheckEmailPlusApi(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'status' => 'success',
                'email' => 'test@example.com',
                'breaches' => [
                    [
                        'breach_id' => 'Adobe',
                        'breached_date' => '2013-10-04',
                        'logo' => 'https://example.com/adobe.png',
                        'password_risk' => 'high',
                        'searchable' => 'yes',
                        'xposed_data' => 'emails,passwords',
                        'xposed_records' => 153000000,
                        'xposure_desc' => 'Adobe breach description',
                        'domain' => 'adobe.com',
                    ],
                ],
            ])),
        ]);

        $config = new Configuration(apiKey: 'test-api-key');
        $client = $this->createClientWithMock($mock, $config);
        $result = $client->checkEmail('test@example.com');

        $this->assertInstanceOf(EmailBreachDetailedResponse::class, $result);
        $this->assertSame('success', $result->status);
        $this->assertSame('test@example.com', $result->email);
        $this->assertCount(1, $result->breaches);
        $this->assertSame('Adobe', $result->breaches[0]->breachId);
        $this->assertSame('2013-10-04', $result->breaches[0]->breachedDate);
        $this->assertSame(153000000, $result->breaches[0]->xposedRecords);
        $this->assertSame('adobe.com', $result->breaches[0]->domain);
    }

    public function testCheckEmailIncludeDetails(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'breaches' => [['Adobe', 'LinkedIn', 'Dropbox']],
                'email' => 'test@example.com',
                'status' => 'success',
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->checkEmail('test@example.com', includeDetails: true);

        $this->assertInstanceOf(EmailBreachResponse::class, $result);
        $this->assertSame(['Adobe', 'LinkedIn', 'Dropbox'], $result->breaches);
        $this->assertSame('test@example.com', $result->email);
        $this->assertSame('success', $result->status);

        $lastRequest = $mock->getLastRequest();
        $this->assertNotNull($lastRequest);
        $this->assertSame('include_details=true', $lastRequest->getUri()->getQuery());
    }

    public function testCheckEmailFlatBreachesList(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'breaches' => ['Adobe', 'LinkedIn'],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->checkEmail('test@example.com');

        $this->assertInstanceOf(EmailBreachResponse::class, $result);
        $this->assertSame(['Adobe', 'LinkedIn'], $result->breaches);
    }

    public function testCheckEmailValidatesEmail(): void
    {
        $mock = new MockHandler([]);
        $client = $this->createClientWithMock($mock);

        $this->expectException(\XposedOrNot\Exceptions\ValidationException::class);
        $client->checkEmail('invalid-email');
    }

    public function testBreachAnalytics(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'ExposedBreaches' => [
                    'breaches_details' => [
                        ['breach' => 'Adobe', 'details' => 'test'],
                    ],
                ],
                'BreachesSummary' => ['total' => 5],
                'BreachMetrics' => ['risk' => 'high'],
                'PastesSummary' => ['total' => 2],
                'ExposedPastes' => [['id' => 'paste1']],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->breachAnalytics('test@example.com');

        $this->assertInstanceOf(BreachAnalyticsResponse::class, $result);
        $this->assertCount(1, $result->exposedBreaches->breaches);
        $this->assertSame(['total' => 5], $result->breachesSummary);
        $this->assertSame(['risk' => 'high'], $result->breachMetrics->metrics);
        $this->assertSame(['total' => 2], $result->pastesSummary);
        $this->assertCount(1, $result->exposedPastes);
    }

    public function testBreachAnalyticsParsesSiteString(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'BreachesSummary' => ['site' => 'Adobe;LinkedIn;Dropbox'],
                'ExposedBreaches' => [
                    'breaches_details' => [
                        ['breach' => 'Adobe', 'details' => 'test'],
                    ],
                ],
                'PastesSummary' => ['cnt' => 2],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->breachAnalytics('test@example.com');

        $this->assertSame(['Adobe', 'LinkedIn', 'Dropbox'], $result->breachNames);
        $this->assertSame(3, $result->breachesCount);
        $this->assertSame(1, $result->exposuresCount);
        $this->assertSame(2, $result->pastesCount);
    }

    public function testBreachAnalyticsNumericSiteFallback(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'BreachesSummary' => [
                    'site' => 3,
                    'exposures' => 5,
                    'first_breach' => '2013-10-04',
                ],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->breachAnalytics('test@example.com');

        $this->assertSame([], $result->breachNames);
        $this->assertSame(3, $result->breachesCount);
        $this->assertSame(5, $result->exposuresCount);
        $this->assertSame('2013-10-04', $result->firstBreach);
    }

    public function testBreachAnalyticsWithToken(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'BreachesSummary' => ['site' => 'Adobe'],
            ])),
        ]);

        $client = $this->createClientWithMock($mock);
        $result = $client->breachAnalytics('test@example.com', token: 'sensitive-token');

        $this->assertInstanceOf(BreachAnalyticsResponse::class, $result);

        $lastRequest = $mock->getLastRequest();
        $this->assertNotNull($lastRequest);
        $this->assertSame(
            'email=test%40example.com&token=sensitive-token',
            $lastRequest->getUri()->getQuery(),
        );
    }
}

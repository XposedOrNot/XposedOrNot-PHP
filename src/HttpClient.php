<?php

declare(strict_types=1);

namespace XposedOrNot;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Response;
use XposedOrNot\Exceptions\ApiException;
use XposedOrNot\Exceptions\AuthenticationException;
use XposedOrNot\Exceptions\NetworkException;
use XposedOrNot\Exceptions\NotFoundException;
use XposedOrNot\Exceptions\RateLimitException;
use XposedOrNot\Exceptions\ValidationException;

/**
 * HTTP wrapper with retry logic and client-side rate limiting.
 */
class HttpClient
{
    private Client $client;
    private float $lastRequestTime = 0.0;

    /** @var int[] Retry delays in seconds for each attempt. */
    private array $retryDelays = [1, 2, 4];

    public function __construct(
        private readonly Configuration $config,
        ?Client $client = null,
    ) {
        $this->client = $client ?? new Client([
            'timeout' => $this->config->timeout,
        ]);
    }

    /**
     * Perform a GET request with retry and rate limiting.
     *
     * @param string $url Full request URL.
     * @param array<string, string> $query Query parameters.
     * @param bool $rateLimited Whether client-side rate limiting applies.
     * @param array<string, string> $extraHeaders Additional headers for this request.
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws RateLimitException
     * @throws NotFoundException
     * @throws AuthenticationException
     * @throws NetworkException
     * @throws ApiException
     */
    public function get(
        string $url,
        array $query = [],
        bool $rateLimited = true,
        array $extraHeaders = [],
    ): array {
        return $this->request('GET', $url, $query, $rateLimited, $extraHeaders);
    }

    /**
     * Perform a POST request with retry and rate limiting.
     *
     * @param string $url Full request URL.
     * @param array<string, string> $query Query parameters.
     * @param bool $rateLimited Whether client-side rate limiting applies.
     * @param array<string, string> $extraHeaders Additional headers for this request.
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws RateLimitException
     * @throws NotFoundException
     * @throws AuthenticationException
     * @throws NetworkException
     * @throws ApiException
     */
    public function post(
        string $url,
        array $query = [],
        bool $rateLimited = true,
        array $extraHeaders = [],
    ): array {
        return $this->request('POST', $url, $query, $rateLimited, $extraHeaders);
    }

    /**
     * Build request options and execute with retry.
     *
     * @param array<string, string> $query
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    private function request(
        string $method,
        string $url,
        array $query,
        bool $rateLimited,
        array $extraHeaders,
    ): array {
        if ($rateLimited) {
            $this->applyRateLimit();
        }

        $headers = array_merge($this->config->headers, $extraHeaders);

        foreach ($headers as $key => $value) {
            if (preg_match('/[\r\n]/', $key . $value)) {
                throw new ValidationException('Header contains invalid characters');
            }
        }

        $options = [
            'headers' => $headers,
        ];

        if (!empty($query)) {
            $options['query'] = $query;
        }

        return $this->executeWithRetry($method, $url, $options);
    }

    /**
     * Execute a request with exponential backoff retry on 429.
     *
     * @param string $method HTTP method.
     * @param string $url
     * @param array<string, mixed> $options Guzzle request options.
     * @return array<string, mixed>
     */
    private function executeWithRetry(string $method, string $url, array $options): array
    {
        $maxRetries = $this->config->maxRetries;
        $attempt = 0;

        while (true) {
            try {
                $response = $this->client->request($method, $url, $options);
                $this->lastRequestTime = microtime(true);

                return $this->decodeResponse($response);
            } catch (ConnectException $e) {
                throw new NetworkException(
                    'Network error: unable to connect to the API',
                    0,
                    $e,
                );
            } catch (RequestException $e) {
                $statusCode = $e->hasResponse()
                    ? $e->getResponse()->getStatusCode()
                    : 0;

                if ($statusCode === 429 && $attempt < $maxRetries) {
                    $delay = $this->retryDelays[$attempt] ?? (int) pow(2, $attempt);
                    sleep($delay);
                    $attempt++;
                    continue;
                }

                $this->handleErrorResponse($statusCode, $e);
            }
        }
    }

    /**
     * Apply client-side rate limiting (1 request per second).
     */
    private function applyRateLimit(): void
    {
        if ($this->lastRequestTime > 0) {
            $elapsed = microtime(true) - $this->lastRequestTime;
            $waitTime = 1.0 - $elapsed;

            if ($waitTime > 0) {
                usleep((int) ($waitTime * 1_000_000));
            }
        }
    }

    /**
     * Decode a JSON response body.
     *
     * @return array<string, mixed>
     * @throws ApiException
     */
    private function decodeResponse(Response $response): array
    {
        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiException(
                'Failed to parse API response',
                $response->getStatusCode(),
                $body,
            );
        }

        if (!is_array($data)) {
            throw new ApiException(
                'Unexpected response format.',
                $response->getStatusCode(),
                $body,
            );
        }

        return $data;
    }

    /**
     * Map HTTP error status codes to specific exceptions.
     *
     * @throws RateLimitException
     * @throws NotFoundException
     * @throws AuthenticationException
     * @throws ApiException
     */
    private function handleErrorResponse(int $statusCode, RequestException $e): never
    {
        $responseBody = $e->hasResponse()
            ? (string) $e->getResponse()->getBody()
            : '';

        match ($statusCode) {
            401, 403 => throw new AuthenticationException(
                'Authentication failed. Check your API key.',
                $statusCode,
                $e,
            ),
            404 => throw new NotFoundException(
                'Resource not found.',
                $statusCode,
                $e,
            ),
            429 => throw new RateLimitException(
                'Rate limit exceeded. Retry later.',
                $statusCode,
                $e,
            ),
            default => throw new ApiException(
                "API error (HTTP {$statusCode})",
                $statusCode,
                $responseBody,
                $e,
            ),
        };
    }
}

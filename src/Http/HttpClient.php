<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Mkhab7\InstagramGraph\Auth\AccessToken;
use Mkhab7\InstagramGraph\Exceptions\{
    AuthenticationException,
    InstagramGraphException,
    RateLimitException,
    ValidationException
};
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * HTTP client abstraction for Instagram Graph API.
 */
class HttpClient
{
    private Client $client;

    public function __construct(
        private readonly string $baseUri,
        private ?AccessToken $accessToken = null,
        private readonly LoggerInterface $logger,
        private readonly array $options = []
    ) {
        $this->client = new Client([
            'base_uri'        => $this->baseUri,
            'timeout'         => $this->options['timeout'] ?? 30,
            'connect_timeout' => $this->options['connect_timeout'] ?? 10,
            'headers'         => [
                'Accept'     => 'application/json',
                'User-Agent' => 'mkhab7/php-instagram-graph v1.0.0',
                ...$this->options['headers'] ?? [],
            ],
        ]);
    }

    /**
     * Make a GET request.
     */
    public function get(string $endpoint, array $params = []): array
    {
        $this->logger->debug('Making GET request', [
            'endpoint' => $endpoint,
            'params'   => $params,
        ]);

        try {
            $response = $this->client->get($endpoint, [
                RequestOptions::QUERY   => $this->prepareParams($params),
                RequestOptions::HEADERS => $this->getHeaders(),
            ]);

            return $this->handleResponse($response);
        } catch (GuzzleException $e) {
            return $this->handleException($e, 'GET', $endpoint);
        }
    }

    /**
     * Make a POST request.
     */
    public function post(string $endpoint, array $data = []): array
    {
        $this->logger->debug('Making POST request', [
            'endpoint' => $endpoint,
            'data'     => $data,
        ]);

        try {
            $response = $this->client->post($endpoint, [
                RequestOptions::JSON    => $data,
                RequestOptions::HEADERS => $this->getHeaders(),
            ]);

            return $this->handleResponse($response);
        } catch (GuzzleException $e) {
            return $this->handleException($e, 'POST', $endpoint);
        }
    }

    /**
     * Make a DELETE request.
     */
    public function delete(string $endpoint, array $params = []): array
    {
        $this->logger->debug('Making DELETE request', [
            'endpoint' => $endpoint,
            'params'   => $params,
        ]);

        try {
            $response = $this->client->delete($endpoint, [
                RequestOptions::QUERY   => $this->prepareParams($params),
                RequestOptions::HEADERS => $this->getHeaders(),
            ]);

            return $this->handleResponse($response);
        } catch (GuzzleException $e) {
            return $this->handleException($e, 'DELETE', $endpoint);
        }
    }

    /**
     * Make a PUT request.
     */
    public function put(string $endpoint, array $data = []): array
    {
        $this->logger->debug('Making PUT request', [
            'endpoint' => $endpoint,
            'data'     => $data,
        ]);

        try {
            $response = $this->client->put($endpoint, [
                RequestOptions::JSON    => $data,
                RequestOptions::HEADERS => $this->getHeaders(),
            ]);

            return $this->handleResponse($response);
        } catch (GuzzleException $e) {
            return $this->handleException($e, 'PUT', $endpoint);
        }
    }

    /**
     * Set access token.
     */
    public function setAccessToken(?AccessToken $accessToken): void
    {
        $this->accessToken = $accessToken;
    }

    /**
     * Get current access token.
     */
    public function getAccessToken(): ?AccessToken
    {
        return $this->accessToken;
    }

    /**
     * Prepare request headers.
     */
    private function getHeaders(): array
    {
        $headers = ['Content-Type' => 'application/json'];

        if ($this->accessToken) {
            $headers['Authorization'] = "Bearer {$this->accessToken->getToken()}";
        }

        return $headers;
    }

    /**
     * Prepare query parameters with access token.
     */
    private function prepareParams(array $params): array
    {
        if ($this->accessToken && !isset($params['access_token'])) {
            $params['access_token'] = $this->accessToken->getToken();
        }

        return $params;
    }

    /**
     * Handle HTTP response.
     */
    private function handleResponse(ResponseInterface $response): array
    {
        $statusCode = $response->getStatusCode();
        $content = $response->getBody()->getContents();

        $this->logger->debug('Response received', [
            'status_code'    => $statusCode,
            'content_length' => strlen($content),
        ]);

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InstagramGraphException(
                'Invalid JSON response: ' . json_last_error_msg()
            );
        }

        // Handle API errors in successful HTTP responses
        if (isset($data['error'])) {
            $this->handleApiError($data['error'], $statusCode);
        }

        return $data;
    }

    /**
     * Handle Guzzle exceptions.
     */
    private function handleException(GuzzleException $e, string $method, string $endpoint): never
    {
        $this->logger->error('HTTP request failed', [
            'method'    => $method,
            'endpoint'  => $endpoint,
            'exception' => $e->getMessage(),
        ]);

        // بررسی کن که Exception متد hasResponse رو داره
        if (method_exists($e, 'hasResponse') && $e->hasResponse()) {
            $response = $e->getResponse();
            $statusCode = $response->getStatusCode();
            $content = $response->getBody()->getContents();

            $errorData = json_decode($content, true);

            if (isset($errorData['error'])) {
                $this->handleApiError($errorData['error'], $statusCode);
            }
        }

        throw new InstagramGraphException(
            "HTTP request failed: {$e->getMessage()}",
            previous: $e
        );
    }

    /**
     * Handle Instagram API errors.
     */
    private function handleApiError(array $error, int $statusCode): never
    {
        $errorCode = $error['code'] ?? 0;
        $errorMessage = $error['message'] ?? 'Unknown error';
        $errorType = $error['type'] ?? 'UnknownError';

        $this->logger->error('Instagram API error', [
            'error_code'    => $errorCode,
            'error_type'    => $errorType,
            'error_message' => $errorMessage,
            'status_code'   => $statusCode,
        ]);

        throw match ($statusCode) {
            401     => new AuthenticationException($errorMessage, $errorCode),
            400     => new ValidationException($errorMessage, $errorCode),
            429     => new RateLimitException($errorMessage, $errorCode),
            default => new InstagramGraphException($errorMessage, $errorCode)
        };
    }
}

<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph;

use Mkhab7\InstagramGraph\Auth\AccessToken;
use Mkhab7\InstagramGraph\Auth\AuthenticationManager;
use Mkhab7\InstagramGraph\Exceptions\InstagramGraphException;
use Mkhab7\InstagramGraph\Http\HttpClient;
use Mkhab7\InstagramGraph\Services\{
    CommentService,
    InsightsService,
    MediaService,
    MessagingService,
    UserService,
    WebhookService
};
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Main Instagram Graph API client with modern PHP 8.4 features.
 */
readonly class InstagramGraph
{
    private HttpClient $httpClient;

    private AuthenticationManager $authManager;

    public function __construct(
        private string $appId,
        private string $appSecret,
        private string $redirectUri,
        private ?AccessToken $accessToken = null,
        private string $apiVersion = 'v21.0',
        private ?LoggerInterface $logger = null,
        private array $options = []
    ) {
        $this->httpClient = new HttpClient(
            baseUri: "https://graph.instagram.com/{$this->apiVersion}/",
            accessToken: $this->accessToken,
            logger: $this->logger ?? new NullLogger(),
            options: $this->options
        );

        $this->authManager = new AuthenticationManager(
            appId: $this->appId,
            appSecret: $this->appSecret,
            redirectUri: $this->redirectUri,
            httpClient: $this->httpClient
        );
    }

    /**
     * Create Instagram Graph client with access token.
     */
    public static function withAccessToken(
        string $appId,
        string $appSecret,
        string $redirectUri,
        AccessToken $accessToken,
        array $options = []
    ): self {
        return new self(
            appId: $appId,
            appSecret: $appSecret,
            redirectUri: $redirectUri,
            accessToken: $accessToken,
            options: $options
        );
    }

    /**
     * Create Instagram Graph client for authentication flow.
     */
    public static function forAuthentication(
        string $appId,
        string $appSecret,
        string $redirectUri,
        array $options = []
    ): self {
        return new self(
            appId: $appId,
            appSecret: $appSecret,
            redirectUri: $redirectUri,
            options: $options
        );
    }

    /**
     * Get authentication manager for OAuth flow.
     */
    public function auth(): AuthenticationManager
    {
        return $this->authManager;
    }

    /**
     * Get user service for user-related operations.
     */
    public function users(): UserService
    {
        $this->ensureAuthenticated();

        return new UserService($this->httpClient);
    }

    /**
     * Get media service for media-related operations.
     */
    public function media(): MediaService
    {
        $this->ensureAuthenticated();

        return new MediaService($this->httpClient);
    }

    /**
     * Get comment service for comment management.
     */
    public function comments(): CommentService
    {
        $this->ensureAuthenticated();

        return new CommentService($this->httpClient);
    }

    /**
     * Get messaging service for direct messages.
     */
    public function messaging(): MessagingService
    {
        $this->ensureAuthenticated();

        return new MessagingService($this->httpClient);
    }

    /**
     * Get insights service for analytics.
     */
    public function insights(): InsightsService
    {
        $this->ensureAuthenticated();

        return new InsightsService($this->httpClient);
    }

    /**
     * Get webhook service for webhook management.
     */
    public function webhooks(): WebhookService
    {
        $this->ensureAuthenticated();

        return new WebhookService($this->httpClient);
    }

    /**
     * Set access token for authenticated requests.
     */
    public function setAccessToken(AccessToken $accessToken): self
    {
        $this->httpClient->setAccessToken($accessToken);

        return $this;
    }

    /**
     * Get current access token.
     */
    public function getAccessToken(): ?AccessToken
    {
        return $this->accessToken;
    }

    /**
     * Check if client is authenticated.
     */
    public function isAuthenticated(): bool
    {
        return $this->accessToken !== null && !$this->accessToken->isExpired();
    }

    /**
     * Make a direct GET request to the API.
     */
    public function get(string $endpoint, array $params = []): array
    {
        $this->ensureAuthenticated();

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Make a direct POST request to the API.
     */
    public function post(string $endpoint, array $data = []): array
    {
        $this->ensureAuthenticated();

        return $this->httpClient->post($endpoint, $data);
    }

    /**
     * Make a direct DELETE request to the API.
     */
    public function delete(string $endpoint, array $params = []): array
    {
        $this->ensureAuthenticated();

        return $this->httpClient->delete($endpoint, $params);
    }

    /**
     * Get the underlying HTTP client.
     */
    public function getHttpClient(): HttpClient
    {
        return $this->httpClient;
    }

    /**
     * Ensure the client is authenticated before making API calls.
     */
    private function ensureAuthenticated(): void
    {
        if (!$this->isAuthenticated()) {
            throw new InstagramGraphException(
                'Instagram Graph client is not authenticated. Please set an access token.'
            );
        }
    }
}

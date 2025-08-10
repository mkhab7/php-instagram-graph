<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Auth;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Mkhab7\InstagramGraph\Exceptions\{
    AuthenticationException,
    InstagramGraphException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * Authentication manager for Instagram Graph API OAuth flow.
 */
class AuthenticationManager
{
    private Client $oauthClient;

    public function __construct(
        private readonly string $appId,
        private readonly string $appSecret,
        private readonly string $redirectUri,
        private readonly HttpClient $httpClient
    ) {
        $this->oauthClient = new Client([
            'timeout' => 30,
            'headers' => [
                'Accept'     => 'application/json',
                'User-Agent' => 'mkhab7/php-instagram-graph v1.0.0',
            ],
        ]);
    }

    /**
     * Generate Instagram authorization URL.
     */
    public function getAuthorizationUrl(
        array $scopes = ['instagram_business_basic'],
        ?string $state = null,
        bool $forceReauth = false
    ): string {
        $params = [
            'client_id'       => $this->appId,
            'redirect_uri'    => $this->redirectUri,
            'scope'           => implode(',', $scopes),
            'response_type'   => 'code',
            'enable_fb_login' => 0,
        ];

        if ($state !== null) {
            $params['state'] = $state;
        }

        if ($forceReauth) {
            $params['force_authentication'] = 1;
            $params['force_reauth'] = 1;
        }

        return 'https://www.instagram.com/oauth/authorize?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for short-lived access token.
     */
    public function exchangeCodeForToken(string $code): AccessToken
    {
        try {
            $response = $this->oauthClient->post('https://api.instagram.com/oauth/access_token', [
                'form_params' => [
                    'client_id'     => $this->appId,
                    'client_secret' => $this->appSecret,
                    'grant_type'    => 'authorization_code',
                    'redirect_uri'  => $this->redirectUri,
                    'code'          => $code,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new AuthenticationException('Invalid JSON response from Instagram API');
            }

            if (isset($data['error'])) {
                throw new AuthenticationException(
                    $data['error']['message'] ?? 'Authentication failed',
                    $data['error']['code'] ?? 0
                );
            }

            return AccessToken::fromArray($data);

        } catch (GuzzleException $e) {
            throw new AuthenticationException(
                'Failed to exchange code for token: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Exchange short-lived token for long-lived token.
     */
    public function exchangeForLongLivedToken(AccessToken $shortLivedToken): AccessToken
    {
        try {
            $response = $this->oauthClient->get('https://graph.instagram.com/access_token', [
                'query' => [
                    'grant_type'    => 'ig_exchange_token',
                    'client_secret' => $this->appSecret,
                    'access_token'  => $shortLivedToken->getToken(),
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new AuthenticationException('Invalid JSON response from Instagram API');
            }

            if (isset($data['error'])) {
                throw new AuthenticationException(
                    $data['error']['message'] ?? 'Token exchange failed',
                    $data['error']['code'] ?? 0
                );
            }

            return AccessToken::longLived(
                token: $data['access_token'],
                userId: $shortLivedToken->getUserId(),
                scopes: $shortLivedToken->getScopes()
            );

        } catch (GuzzleException $e) {
            throw new AuthenticationException(
                'Failed to exchange for long-lived token: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Complete OAuth flow - exchange code and get long-lived token.
     */
    public function completeOAuthFlow(string $code): AccessToken
    {
        $shortLivedToken = $this->exchangeCodeForToken($code);

        return $this->exchangeForLongLivedToken($shortLivedToken);
    }

    /**
     * Refresh access token (if supported).
     */
    public function refreshToken(AccessToken $accessToken): AccessToken
    {
        try {
            $response = $this->oauthClient->get('https://graph.instagram.com/refresh_access_token', [
                'query' => [
                    'grant_type'   => 'ig_refresh_token',
                    'access_token' => $accessToken->getToken(),
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new AuthenticationException('Invalid JSON response from Instagram API');
            }

            if (isset($data['error'])) {
                throw new AuthenticationException(
                    $data['error']['message'] ?? 'Token refresh failed',
                    $data['error']['code'] ?? 0
                );
            }

            return AccessToken::longLived(
                token: $data['access_token'],
                userId: $accessToken->getUserId(),
                scopes: $accessToken->getScopes()
            );

        } catch (GuzzleException $e) {
            throw new AuthenticationException(
                'Failed to refresh token: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Validate access token by making a test API call.
     */
    public function validateToken(AccessToken $accessToken): bool
    {
        try {
            $this->httpClient->setAccessToken($accessToken);
            $response = $this->httpClient->get('me', ['fields' => 'id']);

            return isset($response['id']);
        } catch (InstagramGraphException) {
            return false;
        }
    }

    /**
     * Get user info during authentication flow.
     */
    public function getUserInfo(AccessToken $accessToken, array $fields = []): array
    {
        if (empty($fields)) {
            $fields = ['id', 'username', 'account_type', 'media_count'];
        }

        $this->httpClient->setAccessToken($accessToken);

        return $this->httpClient->get('me', [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Revoke access token.
     */
    public function revokeToken(AccessToken $accessToken): bool
    {
        try {
            $response = $this->oauthClient->delete('https://graph.instagram.com/me/permissions', [
                'query' => [
                    'access_token' => $accessToken->getToken(),
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return isset($data['success']) && $data['success'] === true;

        } catch (GuzzleException) {
            return false;
        }
    }

    /**
     * Get available scopes for Instagram API.
     */
    public static function getAvailableScopes(): array
    {
        return [
            'instagram_business_basic'           => 'Basic access to Instagram business accounts',
            'instagram_business_manage_messages' => 'Manage Instagram direct messages',
            'instagram_business_manage_comments' => 'Manage comments on Instagram media',
            'instagram_business_content_publish' => 'Publish content to Instagram',
            'pages_show_list'                    => 'Access to Facebook pages list',
            'pages_read_engagement'              => 'Read page engagement data',
            'business_management'                => 'Business management access',
        ];
    }

    /**
     * Generate secure random state parameter.
     */
    public static function generateState(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Verify state parameter.
     */
    public static function verifyState(string $provided, string $expected): bool
    {
        return hash_equals($expected, $provided);
    }
}

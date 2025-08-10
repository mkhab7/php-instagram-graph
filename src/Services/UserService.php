<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Services;

use Mkhab7\InstagramGraph\Data\User;
use Mkhab7\InstagramGraph\Exceptions\{
    InstagramGraphException,
    ValidationException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * User service for Instagram Graph API user operations.
 */
class UserService
{
    public function __construct(
        private readonly HttpClient $httpClient
    ) {
    }

    /**
     * Get current user information.
     */
    public function me(array $fields = []): User
    {
        if (empty($fields)) {
            $fields = [
                'id',
                'username',
                'account_type',
                'name',
                'biography',
                'website',
                'profile_picture_url',
                'followers_count',
                'follows_count',
                'media_count',
            ];
        }

        $response = $this->httpClient->get('me', [
            'fields' => implode(',', $fields),
        ]);

        return User::fromArray($response);
    }

    /**
     * Get user by ID.
     */
    public function getUser(string $userId, array $fields = []): User
    {
        $this->validateUserId($userId);

        if (empty($fields)) {
            $fields = [
                'id',
                'username',
                'account_type',
                'name',
                'biography',
                'website',
                'profile_picture_url',
                'followers_count',
                'follows_count',
                'media_count',
            ];
        }

        $response = $this->httpClient->get($userId, [
            'fields' => implode(',', $fields),
        ]);

        return User::fromArray($response);
    }

    /**
     * Get user's media.
     */
    public function getUserMedia(
        ?string $userId = null,
        array $fields = [],
        ?int $limit = null,
        ?string $before = null,
        ?string $after = null
    ): array {
        $endpoint = $userId ? "{$userId}/media" : 'me/media';

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'caption',
                'media_url',
                'permalink',
                'thumbnail_url',
                'timestamp',
                'username',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100); // Limit between 1-100
        }

        if ($before !== null) {
            $params['before'] = $before;
        }

        if ($after !== null) {
            $params['after'] = $after;
        }

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Search for users using business discovery.
     */
    public function searchUsers(
        string $query,
        array $fields = [],
        ?int $limit = null
    ): array {
        if (empty($fields)) {
            $fields = [
                'id',
                'username',
                'name',
                'profile_picture_url',
                'followers_count',
                'media_count',
            ];
        }

        $params = [
            'q'      => $query,
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 50);
        }

        return $this->httpClient->get('ig_hashtag_search', $params);
    }

    /**
     * Get business discovery data for a user.
     */
    public function getBusinessDiscovery(
        string $username,
        array $fields = []
    ): array {
        if (empty($fields)) {
            $fields = [
                'id',
                'username',
                'name',
                'biography',
                'website',
                'profile_picture_url',
                'followers_count',
                'follows_count',
                'media_count',
            ];
        }

        $businessDiscoveryFields = 'business_discovery.username(' . $username . '){' . implode(',', $fields) . '}';

        $response = $this->httpClient->get('me', [
            'fields' => $businessDiscoveryFields,
        ]);

        return $response['business_discovery'] ?? [];
    }

    /**
     * Get user's stories.
     */
    public function getUserStories(?string $userId = null, array $fields = []): array
    {
        $endpoint = $userId ? "{$userId}/stories" : 'me/stories';

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'media_url',
                'timestamp',
            ];
        }

        return $this->httpClient->get($endpoint, [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Get user's recently searched hashtags.
     */
    public function getRecentlySearchedHashtags(?int $limit = null): array
    {
        $params = [];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 30);
        }

        return $this->httpClient->get('me/recently_searched_hashtags', $params);
    }

    /**
     * Get user's tagged media.
     */
    public function getTaggedMedia(
        ?string $userId = null,
        array $fields = [],
        ?int $limit = null
    ): array {
        $endpoint = $userId ? "{$userId}/tags" : 'me/tags';

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'caption',
                'media_url',
                'permalink',
                'timestamp',
                'username',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Get user's live media.
     */
    public function getLiveMedia(?string $userId = null, array $fields = []): array
    {
        $endpoint = $userId ? "{$userId}/live_media" : 'me/live_media';

        if (empty($fields)) {
            $fields = [
                'id',
                'status',
                'creation_time',
                'stream_url',
            ];
        }

        return $this->httpClient->get($endpoint, [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Get user's product catalog.
     */
    public function getProductCatalog(?string $userId = null): array
    {
        $endpoint = $userId ? "{$userId}/product_catalog" : 'me/product_catalog';

        return $this->httpClient->get($endpoint);
    }

    /**
     * Get user's available catalogs.
     */
    public function getAvailableCatalogs(?string $userId = null): array
    {
        $endpoint = $userId ? "{$userId}/available_catalogs" : 'me/available_catalogs';

        return $this->httpClient->get($endpoint);
    }

    /**
     * Get user's content publishing limit.
     */
    public function getContentPublishingLimit(?string $userId = null): array
    {
        $endpoint = $userId ? "{$userId}/content_publishing_limit" : 'me/content_publishing_limit';

        return $this->httpClient->get($endpoint, [
            'fields' => 'quota_usage,config',
        ]);
    }

    /**
     * Check if user exists and is accessible.
     */
    public function userExists(string $userId): bool
    {
        try {
            $this->httpClient->get($userId, ['fields' => 'id']);

            return true;
        } catch (InstagramGraphException) {
            return false;
        }
    }

    /**
     * Get user's account insights (requires business account).
     */
    public function getAccountInsights(
        string $metric = 'impressions,reach,profile_views',
        string $period = 'day',
        ?\DateTime $since = null,
        ?\DateTime $until = null,
        ?string $userId = null
    ): array {
        $endpoint = $userId ? "{$userId}/insights" : 'me/insights';

        $params = [
            'metric' => $metric,
            'period' => $period,
        ];

        if ($since !== null) {
            $params['since'] = $since->format('Y-m-d');
        }

        if ($until !== null) {
            $params['until'] = $until->format('Y-m-d');
        }

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Get user's audience insights.
     */
    public function getAudienceInsights(
        string $metric = 'audience_gender_age,audience_locale,audience_country',
        string $period = 'lifetime',
        ?string $userId = null
    ): array {
        $endpoint = $userId ? "{$userId}/insights" : 'me/insights';

        return $this->httpClient->get($endpoint, [
            'metric' => $metric,
            'period' => $period,
        ]);
    }

    /**
     * Get user's online followers.
     */
    public function getOnlineFollowers(
        string $metric = 'online_followers',
        ?\DateTime $since = null,
        ?\DateTime $until = null,
        ?string $userId = null
    ): array {
        $endpoint = $userId ? "{$userId}/insights" : 'me/insights';

        $params = [
            'metric' => $metric,
            'period' => 'lifetime',
        ];

        if ($since !== null) {
            $params['since'] = $since->format('Y-m-d');
        }

        if ($until !== null) {
            $params['until'] = $until->format('Y-m-d');
        }

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Validate user ID format.
     */
    private function validateUserId(string $userId): void
    {
        if (empty($userId)) {
            throw new ValidationException('User ID cannot be empty');
        }

        if (!preg_match('/^\d+$/', $userId)) {
            throw new ValidationException('User ID must be numeric');
        }
    }
}

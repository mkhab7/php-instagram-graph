<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Services;

use Mkhab7\InstagramGraph\Data\Media;
use Mkhab7\InstagramGraph\Exceptions\{
    InstagramGraphException,
    ValidationException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * Media service for Instagram Graph API media operations.
 */
class MediaService
{
    public function __construct(
        private readonly HttpClient $httpClient
    ) {
    }

    /**
     * Get media by ID.
     */
    public function getMedia(string $mediaId, array $fields = []): Media
    {
        $this->validateMediaId($mediaId);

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
                'like_count',
                'comments_count',
            ];
        }

        $response = $this->httpClient->get($mediaId, [
            'fields' => implode(',', $fields),
        ]);

        return Media::fromArray($response);
    }

    /**
     * Get media children (for carousel posts).
     */
    public function getMediaChildren(string $mediaId, array $fields = []): array
    {
        $this->validateMediaId($mediaId);

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'media_url',
                'permalink',
                'timestamp',
            ];
        }

        $response = $this->httpClient->get("{$mediaId}/children", [
            'fields' => implode(',', $fields),
        ]);

        return array_map(fn ($item) => Media::fromArray($item), $response['data'] ?? []);
    }

    /**
     * Get media insights.
     */
    public function getMediaInsights(
        string $mediaId,
        array $metrics = []
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'engagement'];
        }

        return $this->httpClient->get("{$mediaId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get media comments.
     */
    public function getMediaComments(
        string $mediaId,
        array $fields = [],
        ?int $limit = null,
        ?string $before = null,
        ?string $after = null
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($fields)) {
            $fields = [
                'id',
                'text',
                'timestamp',
                'username',
                'like_count',
                'replies',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        if ($before !== null) {
            $params['before'] = $before;
        }

        if ($after !== null) {
            $params['after'] = $after;
        }

        return $this->httpClient->get("{$mediaId}/comments", $params);
    }

    /**
     * Create media container for publishing.
     */
    public function createMediaContainer(
        string $imageUrl,
        ?string $caption = null,
        ?string $locationId = null,
        array $userTags = [],
        array $productTags = [],
        ?string $thumbOffset = null,
        bool $isCarouselItem = false
    ): array {
        $this->validateUrl($imageUrl);

        $params = ['image_url' => $imageUrl];

        if ($caption !== null) {
            $params['caption'] = $caption;
        }

        if ($locationId !== null) {
            $params['location_id'] = $locationId;
        }

        if (!empty($userTags)) {
            $params['user_tags'] = json_encode($userTags);
        }

        if (!empty($productTags)) {
            $params['product_tags'] = json_encode($productTags);
        }

        if ($thumbOffset !== null) {
            $params['thumb_offset'] = $thumbOffset;
        }

        if ($isCarouselItem) {
            $params['is_carousel_item'] = 'true';
        }

        return $this->httpClient->post('me/media', $params);
    }

    /**
     * Create video media container.
     */
    public function createVideoContainer(
        string $videoUrl,
        ?string $caption = null,
        ?string $locationId = null,
        array $userTags = [],
        array $productTags = [],
        ?string $thumbOffset = null,
        ?string $coverUrl = null,
        bool $isCarouselItem = false
    ): array {
        $this->validateUrl($videoUrl);

        $params = [
            'video_url'  => $videoUrl,
            'media_type' => 'VIDEO',
        ];

        if ($caption !== null) {
            $params['caption'] = $caption;
        }

        if ($locationId !== null) {
            $params['location_id'] = $locationId;
        }

        if (!empty($userTags)) {
            $params['user_tags'] = json_encode($userTags);
        }

        if (!empty($productTags)) {
            $params['product_tags'] = json_encode($productTags);
        }

        if ($thumbOffset !== null) {
            $params['thumb_offset'] = $thumbOffset;
        }

        if ($coverUrl !== null) {
            $params['cover_url'] = $coverUrl;
        }

        if ($isCarouselItem) {
            $params['is_carousel_item'] = 'true';
        }

        return $this->httpClient->post('me/media', $params);
    }

    /**
     * Create carousel container.
     */
    public function createCarouselContainer(
        array $children,
        ?string $caption = null,
        ?string $locationId = null,
        array $userTags = [],
        array $productTags = []
    ): array {
        if (empty($children)) {
            throw new ValidationException('Carousel must have at least one child media item');
        }

        if (count($children) > 10) {
            throw new ValidationException('Carousel cannot have more than 10 items');
        }

        $params = [
            'media_type' => 'CAROUSEL',
            'children'   => implode(',', $children),
        ];

        if ($caption !== null) {
            $params['caption'] = $caption;
        }

        if ($locationId !== null) {
            $params['location_id'] = $locationId;
        }

        if (!empty($userTags)) {
            $params['user_tags'] = json_encode($userTags);
        }

        if (!empty($productTags)) {
            $params['product_tags'] = json_encode($productTags);
        }

        return $this->httpClient->post('me/media', $params);
    }

    /**
     * Create stories container.
     */
    public function createStoriesContainer(
        string $mediaUrl,
        string $mediaType = 'IMAGE',
        array $stickers = []
    ): array {
        $this->validateUrl($mediaUrl);

        $params = [
            'media_type' => strtoupper($mediaType),
        ];

        if ($mediaType === 'IMAGE') {
            $params['image_url'] = $mediaUrl;
        } else {
            $params['video_url'] = $mediaUrl;
        }

        if (!empty($stickers)) {
            $params['stickers'] = json_encode($stickers);
        }

        return $this->httpClient->post('me/media', $params);
    }

    /**
     * Publish media container.
     */
    public function publishMedia(string $creationId): array
    {
        if (empty($creationId)) {
            throw new ValidationException('Creation ID cannot be empty');
        }

        return $this->httpClient->post('me/media_publish', [
            'creation_id' => $creationId,
        ]);
    }

    /**
     * Check media container status.
     */
    public function getContainerStatus(string $creationId): array
    {
        if (empty($creationId)) {
            throw new ValidationException('Creation ID cannot be empty');
        }

        return $this->httpClient->get($creationId, [
            'fields' => 'status_code,status',
        ]);
    }

    /**
     * Get media product tags.
     */
    public function getMediaProductTags(string $mediaId): array
    {
        $this->validateMediaId($mediaId);

        return $this->httpClient->get("{$mediaId}/product_tags");
    }

    /**
     * Update media product tags.
     */
    public function updateMediaProductTags(string $mediaId, array $productTags): array
    {
        $this->validateMediaId($mediaId);

        return $this->httpClient->post("{$mediaId}/product_tags", [
            'updated_tags' => json_encode($productTags),
        ]);
    }

    /**
     * Delete media product tags.
     */
    public function deleteMediaProductTags(string $mediaId, array $productIds): array
    {
        $this->validateMediaId($mediaId);

        return $this->httpClient->delete("{$mediaId}/product_tags", [
            'deleted_tags' => json_encode($productIds),
        ]);
    }

    /**
     * Search hashtags.
     */
    public function searchHashtags(string $query, ?int $limit = null): array
    {
        if (empty($query)) {
            throw new ValidationException('Search query cannot be empty');
        }

        $params = ['q' => $query];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 50);
        }

        return $this->httpClient->get('ig_hashtag_search', $params);
    }

    /**
     * Get hashtag info.
     */
    public function getHashtagInfo(string $hashtagId, array $fields = []): array
    {
        if (empty($hashtagId)) {
            throw new ValidationException('Hashtag ID cannot be empty');
        }

        if (empty($fields)) {
            $fields = ['id', 'name', 'media_count'];
        }

        return $this->httpClient->get($hashtagId, [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Get hashtag top media.
     */
    public function getHashtagTopMedia(
        string $hashtagId,
        array $fields = [],
        ?int $limit = null
    ): array {
        if (empty($hashtagId)) {
            throw new ValidationException('Hashtag ID cannot be empty');
        }

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'caption',
                'media_url',
                'permalink',
                'timestamp',
                'like_count',
                'comments_count',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 50);
        }

        return $this->httpClient->get("{$hashtagId}/top_media", $params);
    }

    /**
     * Get hashtag recent media.
     */
    public function getHashtagRecentMedia(
        string $hashtagId,
        array $fields = [],
        ?int $limit = null
    ): array {
        if (empty($hashtagId)) {
            throw new ValidationException('Hashtag ID cannot be empty');
        }

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'caption',
                'media_url',
                'permalink',
                'timestamp',
                'like_count',
                'comments_count',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 50);
        }

        return $this->httpClient->get("{$hashtagId}/recent_media", $params);
    }

    /**
     * Get media mentions.
     */
    public function getMediaMentions(
        string $mediaId,
        array $fields = [],
        ?int $limit = null
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'caption',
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

        return $this->httpClient->get("{$mediaId}/tags", $params);
    }

    /**
     * Check if media exists and is accessible.
     */
    public function mediaExists(string $mediaId): bool
    {
        try {
            $this->httpClient->get($mediaId, ['fields' => 'id']);

            return true;
        } catch (InstagramGraphException) {
            return false;
        }
    }

    /**
     * Get video thumbnail.
     */
    public function getVideoThumbnail(string $mediaId): ?string
    {
        try {
            $media = $this->getMedia($mediaId, ['thumbnail_url']);

            return $media->thumbnailUrl;
        } catch (InstagramGraphException) {
            return null;
        }
    }

    /**
     * Batch get media.
     */
    public function batchGetMedia(array $mediaIds, array $fields = []): array
    {
        if (empty($mediaIds)) {
            throw new ValidationException('Media IDs cannot be empty');
        }

        if (count($mediaIds) > 50) {
            throw new ValidationException('Cannot batch more than 50 media items at once');
        }

        if (empty($fields)) {
            $fields = [
                'id',
                'media_type',
                'caption',
                'media_url',
                'permalink',
                'timestamp',
            ];
        }

        $results = [];
        foreach ($mediaIds as $mediaId) {
            try {
                $results[$mediaId] = $this->getMedia($mediaId, $fields);
            } catch (InstagramGraphException $e) {
                $results[$mediaId] = ['error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Get media analytics summary.
     */
    public function getMediaAnalytics(string $mediaId): array
    {
        $insights = $this->getMediaInsights($mediaId, [
            'impressions',
            'reach',
            'engagement',
            'saves',
            'video_views',
        ]);

        $media = $this->getMedia($mediaId, [
            'like_count',
            'comments_count',
            'timestamp',
        ]);

        return [
            'media_id'   => $mediaId,
            'insights'   => $insights,
            'engagement' => [
                'likes'    => $media->likesCount ?? 0,
                'comments' => $media->commentsCount ?? 0,
                'total'    => ($media->likesCount ?? 0) + ($media->commentsCount ?? 0),
            ],
            'published_at' => $media->timestamp?->toISOString(),
        ];
    }

    /**
     * Validate media ID format.
     */
    private function validateMediaId(string $mediaId): void
    {
        if (empty($mediaId)) {
            throw new ValidationException('Media ID cannot be empty');
        }

        if (!preg_match('/^\d+_\d+$/', $mediaId)) {
            throw new ValidationException('Media ID must be in format: {media-id}_{user-id}');
        }
    }

    /**
     * Validate URL format.
     */
    private function validateUrl(string $url): void
    {
        if (empty($url)) {
            throw new ValidationException('URL cannot be empty');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new ValidationException('Invalid URL format');
        }

        if (!str_starts_with($url, 'https://')) {
            throw new ValidationException('URL must use HTTPS protocol');
        }
    }
}

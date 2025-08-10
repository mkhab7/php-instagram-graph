<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Data;

use Carbon\Carbon;

/**
 * Media data transfer object with modern PHP 8.4 features.
 */
readonly class Media
{
    public function __construct(
        public string $id,
        public MediaType $mediaType,
        public ?string $caption = null,
        public ?string $mediaUrl = null,
        public ?string $permalink = null,
        public ?string $thumbnailUrl = null,
        public ?Carbon $timestamp = null,
        public ?string $username = null,
        public ?int $likesCount = null,
        public ?int $commentsCount = null,
        public ?int $playsCount = null,
        public ?int $reachCount = null,
        public ?int $impressionsCount = null,
        public ?int $sharesCount = null,
        public ?int $savesCount = null,
        public ?bool $isCommentEnabled = null,
        public ?string $productType = null,
        public ?string $videoDuration = null,
        public array $children = [],
        public array $hashtags = [],
        public array $mentions = [],
        public array $metadata = []
    ) {
    }

    /**
     * Create from API response array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            mediaType: MediaType::from($data['media_type'] ?? 'IMAGE'),
            caption: $data['caption'] ?? null,
            mediaUrl: $data['media_url'] ?? null,
            permalink: $data['permalink'] ?? null,
            thumbnailUrl: $data['thumbnail_url'] ?? null,
            timestamp: isset($data['timestamp']) ? Carbon::parse($data['timestamp']) : null,
            username: $data['username'] ?? null,
            likesCount: isset($data['like_count']) ? (int) $data['like_count'] : null,
            commentsCount: isset($data['comments_count']) ? (int) $data['comments_count'] : null,
            playsCount: isset($data['plays_count']) ? (int) $data['plays_count'] : null,
            reachCount: isset($data['reach']) ? (int) $data['reach'] : null,
            impressionsCount: isset($data['impressions']) ? (int) $data['impressions'] : null,
            sharesCount: isset($data['shares']) ? (int) $data['shares'] : null,
            savesCount: isset($data['saves']) ? (int) $data['saves'] : null,
            isCommentEnabled: isset($data['is_comment_enabled']) ? (bool) $data['is_comment_enabled'] : null,
            productType: $data['product_type'] ?? null,
            videoDuration: $data['video_duration'] ?? null,
            children: isset($data['children']['data']) ? array_map(
                fn ($child) => self::fromArray($child),
                $data['children']['data']
            ) : [],
            hashtags: self::extractHashtags($data['caption'] ?? ''),
            mentions: self::extractMentions($data['caption'] ?? ''),
            metadata: array_diff_key($data, array_flip([
                'id', 'media_type', 'caption', 'media_url', 'permalink', 'thumbnail_url',
                'timestamp', 'username', 'like_count', 'comments_count', 'plays_count',
                'reach', 'impressions', 'shares', 'saves', 'is_comment_enabled',
                'product_type', 'video_duration', 'children',
            ]))
        );
    }

    /**
     * Check if media is an image.
     */
    public function isImage(): bool
    {
        return $this->mediaType === MediaType::IMAGE;
    }

    /**
     * Check if media is a video.
     */
    public function isVideo(): bool
    {
        return $this->mediaType === MediaType::VIDEO;
    }

    /**
     * Check if media is a carousel.
     */
    public function isCarousel(): bool
    {
        return $this->mediaType === MediaType::CAROUSEL_ALBUM;
    }

    /**
     * Check if media is a reel.
     */
    public function isReel(): bool
    {
        return $this->productType === 'reels' ||
               ($this->isVideo() && $this->videoDuration !== null && (float) $this->videoDuration <= 90);
    }

    /**
     * Check if media is a story.
     */
    public function isStory(): bool
    {
        return $this->productType === 'story';
    }

    /**
     * Check if media is an IGTV video.
     */
    public function isIGTV(): bool
    {
        return $this->productType === 'igtv';
    }

    /**
     * Get engagement rate.
     */
    public function getEngagementRate(?int $followerCount = null): ?float
    {
        if ($followerCount === null || $followerCount === 0) {
            return null;
        }

        $totalEngagements = ($this->likesCount ?? 0) + ($this->commentsCount ?? 0);

        if ($totalEngagements === 0) {
            return null;
        }

        return ($totalEngagements / $followerCount) * 100;
    }

    /**
     * Get total engagement count.
     */
    public function getTotalEngagement(): int
    {
        return ($this->likesCount ?? 0) +
               ($this->commentsCount ?? 0) +
               ($this->sharesCount ?? 0) +
               ($this->savesCount ?? 0);
    }

    /**
     * Get video duration in seconds.
     */
    public function getVideoDurationInSeconds(): ?float
    {
        if ($this->videoDuration === null) {
            return null;
        }

        return (float) $this->videoDuration;
    }

    /**
     * Get formatted video duration (mm:ss).
     */
    public function getFormattedVideoDuration(): ?string
    {
        $seconds = $this->getVideoDurationInSeconds();

        if ($seconds === null) {
            return null;
        }

        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%02d:%02d', $minutes, $remainingSeconds);
    }

    /**
     * Check if media has high engagement.
     */
    public function hasHighEngagement(?int $followerCount = null, float $threshold = 3.0): bool
    {
        $engagementRate = $this->getEngagementRate($followerCount);

        return $engagementRate !== null && $engagementRate >= $threshold;
    }

    /**
     * Get media age in days.
     */
    public function getAgeInDays(): ?int
    {
        if ($this->timestamp === null) {
            return null;
        }

        return $this->timestamp->diffInDays(Carbon::now());
    }

    /**
     * Check if media is recent (posted within X days).
     */
    public function isRecent(int $days = 7): bool
    {
        $age = $this->getAgeInDays();

        return $age !== null && $age <= $days;
    }

    /**
     * Get hashtag count.
     */
    public function getHashtagCount(): int
    {
        return count($this->hashtags);
    }

    /**
     * Get mention count.
     */
    public function getMentionCount(): int
    {
        return count($this->mentions);
    }

    /**
     * Check if media has children (carousel).
     */
    public function hasChildren(): bool
    {
        return !empty($this->children);
    }

    /**
     * Get child media count.
     */
    public function getChildrenCount(): int
    {
        return count($this->children);
    }

    /**
     * Get best performing child media (by likes).
     */
    public function getBestPerformingChild(): ?self
    {
        if (empty($this->children)) {
            return null;
        }

        return array_reduce($this->children, function (?self $best, self $current) {
            if ($best === null) {
                return $current;
            }

            return ($current->likesCount ?? 0) > ($best->likesCount ?? 0) ? $current : $best;
        });
    }

    /**
     * Extract hashtags from caption.
     */
    private static function extractHashtags(string $caption): array
    {
        preg_match_all('/#[\w\u{0080}-\u{FFFF}]+/u', $caption, $matches);

        return array_unique(array_map('strtolower', $matches[0] ?? []));
    }

    /**
     * Extract mentions from caption.
     */
    private static function extractMentions(string $caption): array
    {
        preg_match_all('/@[\w.]+/', $caption, $matches);

        return array_unique(array_map('strtolower', $matches[0] ?? []));
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'id'                       => $this->id,
            'media_type'               => $this->mediaType->value,
            'caption'                  => $this->caption,
            'media_url'                => $this->mediaUrl,
            'permalink'                => $this->permalink,
            'thumbnail_url'            => $this->thumbnailUrl,
            'timestamp'                => $this->timestamp?->toISOString(),
            'username'                 => $this->username,
            'likes_count'              => $this->likesCount,
            'comments_count'           => $this->commentsCount,
            'plays_count'              => $this->playsCount,
            'reach_count'              => $this->reachCount,
            'impressions_count'        => $this->impressionsCount,
            'shares_count'             => $this->sharesCount,
            'saves_count'              => $this->savesCount,
            'is_comment_enabled'       => $this->isCommentEnabled,
            'product_type'             => $this->productType,
            'video_duration'           => $this->videoDuration,
            'formatted_video_duration' => $this->getFormattedVideoDuration(),
            'total_engagement'         => $this->getTotalEngagement(),
            'age_in_days'              => $this->getAgeInDays(),
            'is_recent'                => $this->isRecent(),
            'is_image'                 => $this->isImage(),
            'is_video'                 => $this->isVideo(),
            'is_carousel'              => $this->isCarousel(),
            'is_reel'                  => $this->isReel(),
            'is_story'                 => $this->isStory(),
            'is_igtv'                  => $this->isIGTV(),
            'hashtags'                 => $this->hashtags,
            'mentions'                 => $this->mentions,
            'hashtag_count'            => $this->getHashtagCount(),
            'mention_count'            => $this->getMentionCount(),
            'children_count'           => $this->getChildrenCount(),
            'children'                 => array_map(fn ($child) => $child->toArray(), $this->children),
            'metadata'                 => $this->metadata,
        ];
    }

    /**
     * Convert to JSON.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR);
    }

    /**
     * String representation.
     */
    public function __toString(): string
    {
        $type = $this->mediaType->getLabel();
        $caption = $this->caption ? mb_substr($this->caption, 0, 50) . '...' : 'No caption';

        return "{$type}: {$caption}";
    }
}

/**
 * Media type enumeration.
 */
enum MediaType: string
{
    case IMAGE = 'IMAGE';
    case VIDEO = 'VIDEO';
    case CAROUSEL_ALBUM = 'CAROUSEL_ALBUM';

    /**
     * Get human-readable label.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::IMAGE          => 'Image',
            self::VIDEO          => 'Video',
            self::CAROUSEL_ALBUM => 'Carousel',
        };
    }

    /**
     * Check if media type supports video features.
     */
    public function supportsVideoFeatures(): bool
    {
        return match($this) {
            self::IMAGE => false,
            self::VIDEO, self::CAROUSEL_ALBUM => true,
        };
    }

    /**
     * Get allowed file extensions.
     */
    public function getAllowedExtensions(): array
    {
        return match($this) {
            self::IMAGE          => ['jpg', 'jpeg', 'png'],
            self::VIDEO          => ['mp4', 'mov'],
            self::CAROUSEL_ALBUM => ['jpg', 'jpeg', 'png', 'mp4', 'mov'],
        };
    }
}

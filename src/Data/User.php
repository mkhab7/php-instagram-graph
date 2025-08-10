<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Data;

use Carbon\Carbon;

/**
 * User data transfer object with modern PHP 8.4 features.
 */
readonly class User
{
    public function __construct(
        public string $id,
        public string $username,
        public AccountType $accountType,
        public ?string $name = null,
        public ?string $biography = null,
        public ?string $website = null,
        public ?string $profilePictureUrl = null,
        public ?int $followersCount = null,
        public ?int $followsCount = null,
        public ?int $mediaCount = null,
        public ?bool $hasProfilePicture = null,
        public ?bool $isPublished = null,
        public ?Carbon $createdAt = null,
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
            username: $data['username'],
            accountType: AccountType::from($data['account_type'] ?? 'PERSONAL'),
            name: $data['name'] ?? null,
            biography: $data['biography'] ?? null,
            website: $data['website'] ?? null,
            profilePictureUrl: $data['profile_picture_url'] ?? null,
            followersCount: isset($data['followers_count']) ? (int) $data['followers_count'] : null,
            followsCount: isset($data['follows_count']) ? (int) $data['follows_count'] : null,
            mediaCount: isset($data['media_count']) ? (int) $data['media_count'] : null,
            hasProfilePicture: isset($data['has_profile_picture']) ? (bool) $data['has_profile_picture'] : null,
            isPublished: isset($data['is_published']) ? (bool) $data['is_published'] : null,
            createdAt: isset($data['created_at']) ? Carbon::parse($data['created_at']) : null,
            metadata: array_diff_key($data, array_flip([
                'id', 'username', 'account_type', 'name', 'biography', 'website',
                'profile_picture_url', 'followers_count', 'follows_count', 'media_count',
                'has_profile_picture', 'is_published', 'created_at',
            ]))
        );
    }

    /**
     * Check if user is a business account.
     */
    public function isBusiness(): bool
    {
        return $this->accountType === AccountType::BUSINESS;
    }

    /**
     * Check if user is a creator account.
     */
    public function isCreator(): bool
    {
        return $this->accountType === AccountType::MEDIA_CREATOR;
    }

    /**
     * Check if user is a personal account.
     */
    public function isPersonal(): bool
    {
        return $this->accountType === AccountType::PERSONAL;
    }

    /**
     * Get engagement rate (if followers and media count are available).
     */
    public function getEngagementRate(): ?float
    {
        if ($this->followersCount === null || $this->mediaCount === null || $this->followersCount === 0) {
            return null;
        }

        // This is a simplified calculation - real engagement would need likes/comments data
        return ($this->mediaCount / $this->followersCount) * 100;
    }

    /**
     * Check if user has a verified account (based on metadata).
     */
    public function isVerified(): bool
    {
        return $this->metadata['is_verified'] ?? false;
    }

    /**
     * Get user's display name (name or username).
     */
    public function getDisplayName(): string
    {
        return $this->name ?? $this->username;
    }

    /**
     * Check if profile is complete.
     */
    public function hasCompleteProfile(): bool
    {
        return !empty($this->name) &&
               !empty($this->biography) &&
               $this->hasProfilePicture === true;
    }

    /**
     * Get user's Instagram URL.
     */
    public function getInstagramUrl(): string
    {
        return "https://www.instagram.com/{$this->username}/";
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'id'                   => $this->id,
            'username'             => $this->username,
            'account_type'         => $this->accountType->value,
            'name'                 => $this->name,
            'biography'            => $this->biography,
            'website'              => $this->website,
            'profile_picture_url'  => $this->profilePictureUrl,
            'followers_count'      => $this->followersCount,
            'follows_count'        => $this->followsCount,
            'media_count'          => $this->mediaCount,
            'has_profile_picture'  => $this->hasProfilePicture,
            'is_published'         => $this->isPublished,
            'created_at'           => $this->createdAt?->toISOString(),
            'display_name'         => $this->getDisplayName(),
            'instagram_url'        => $this->getInstagramUrl(),
            'is_business'          => $this->isBusiness(),
            'is_creator'           => $this->isCreator(),
            'is_personal'          => $this->isPersonal(),
            'has_complete_profile' => $this->hasCompleteProfile(),
            'metadata'             => $this->metadata,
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
        return "{$this->getDisplayName()} (@{$this->username})";
    }
}

/**
 * Account type enumeration.
 */
enum AccountType: string
{
    case PERSONAL = 'PERSONAL';
    case BUSINESS = 'BUSINESS';
    case MEDIA_CREATOR = 'MEDIA_CREATOR';

    /**
     * Get human-readable label.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::PERSONAL      => 'Personal',
            self::BUSINESS      => 'Business',
            self::MEDIA_CREATOR => 'Creator',
        };
    }

    /**
     * Check if account type supports business features.
     */
    public function supportsBusinessFeatures(): bool
    {
        return match($this) {
            self::PERSONAL => false,
            self::BUSINESS, self::MEDIA_CREATOR => true,
        };
    }
}

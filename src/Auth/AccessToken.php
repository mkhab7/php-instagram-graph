<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Auth;

use Carbon\Carbon;
use Mkhab7\InstagramGraph\Exceptions\AuthenticationException;

/**
 * Access token class with modern PHP 8.4 features.
 */
readonly class AccessToken
{
    private Carbon $expiresAt;

    public function __construct(
        private string $token,
        private ?int $expiresIn = null,
        private ?string $tokenType = 'Bearer',
        private array $scopes = [],
        private ?string $userId = null,
        private ?Carbon $createdAt = null
    ) {
        $this->expiresAt = $this->calculateExpirationTime();
    }

    /**
     * Create from API response array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            token: $data['access_token'] ?? throw new AuthenticationException('Missing access_token in response'),
            expiresIn: $data['expires_in'] ?? null,
            tokenType: $data['token_type'] ?? 'Bearer',
            scopes: isset($data['scope']) ? explode(',', $data['scope']) : [],
            userId: isset($data['user_id'])?(string)$data['user_id']: null,
            createdAt: Carbon::now()
        );
    }

    /**
     * Create long-lived token.
     */
    public static function longLived(
        string $token,
        ?string $userId = null,
        array $scopes = []
    ): self {
        return new self(
            token: $token,
            expiresIn: 5184000, // 60 days in seconds
            tokenType: 'Bearer',
            scopes: $scopes,
            userId: $userId,
            createdAt: Carbon::now()
        );
    }

    /**
     * Create never-expiring token (for testing).
     */
    public static function permanent(string $token, ?string $userId = null): self
    {
        return new self(
            token: $token,
            expiresIn: null,
            tokenType: 'Bearer',
            scopes: [],
            userId: $userId,
            createdAt: Carbon::now()
        );
    }

    /**
     * Get the token string.
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * Get token type.
     */
    public function getTokenType(): string
    {
        return $this->tokenType ?? 'Bearer';
    }

    /**
     * Get expiration time in seconds.
     */
    public function getExpiresIn(): ?int
    {
        return $this->expiresIn;
    }

    /**
     * Get expiration date.
     */
    public function getExpiresAt(): Carbon
    {
        return $this->expiresAt;
    }

    /**
     * Get scopes.
     */
    public function getScopes(): array
    {
        return $this->scopes;
    }

    /**
     * Get user ID.
     */
    public function getUserId(): ?string
    {
        return $this->userId;
    }

    /**
     * Get creation time.
     */
    public function getCreatedAt(): ?Carbon
    {
        return $this->createdAt;
    }

    /**
     * Check if token is expired.
     */
    public function isExpired(): bool
    {
        if ($this->expiresIn === null) {
            return false; // Never expires
        }

        return Carbon::now()->isAfter($this->expiresAt);
    }

    /**
     * Check if token expires soon (within buffer time).
     */
    public function expiresSoon(int $bufferSeconds = 300): bool
    {
        if ($this->expiresIn === null) {
            return false; // Never expires
        }

        return Carbon::now()->addSeconds($bufferSeconds)->isAfter($this->expiresAt);
    }

    /**
     * Get remaining lifetime in seconds.
     */
    public function getRemainingLifetime(): ?int
    {
        if ($this->expiresIn === null) {
            return null; // Never expires
        }

        $remaining = $this->expiresAt->diffInSeconds(Carbon::now(), false);

        return max(0, (int) $remaining);
    }

    /**
     * Check if token has specific scope.
     */
    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }

    /**
     * Check if token has all required scopes.
     */
    public function hasScopes(array $requiredScopes): bool
    {
        return empty(array_diff($requiredScopes, $this->scopes));
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->token,
            'token_type'   => $this->tokenType,
            'expires_in'   => $this->expiresIn,
            'expires_at'   => $this->expiresAt->toISOString(),
            'scope'        => implode(',', $this->scopes),
            'user_id'      => $this->userId,
            'created_at'   => $this->createdAt?->toISOString(),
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
     * Create from JSON.
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return new self(
            token: $data['access_token'],
            expiresIn: $data['expires_in'] ?? null,
            tokenType: $data['token_type'] ?? 'Bearer',
            scopes: isset($data['scope']) ? explode(',', $data['scope']) : [],
            userId: $data['user_id'] ?? null,
            createdAt: isset($data['created_at']) ? Carbon::parse($data['created_at']) : null
        );
    }

    /**
     * String representation.
     */
    public function __toString(): string
    {
        return $this->token;
    }

    /**
     * Calculate expiration time.
     */
    private function calculateExpirationTime(): Carbon
    {
        if ($this->expiresIn === null) {
            return Carbon::now()->addYears(100); // Never expires (far future)
        }

        $baseTime = $this->createdAt ?? Carbon::now();

        return $baseTime->copy()->addSeconds($this->expiresIn);
    }
}

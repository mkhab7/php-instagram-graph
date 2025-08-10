<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Exceptions;

/**
 * Exception for rate limit errors (HTTP 429).
 */
class RateLimitException extends InstagramGraphException
{
    private ?int $retryAfter = null;

    private ?int $rateLimitReset = null;

    private ?int $rateLimitRemaining = null;

    public function __construct(
        string $message = '',
        int $code = 429,
        ?\Throwable $previous = null,
        array $errorData = [],
        ?int $retryAfter = null,
        ?int $rateLimitReset = null,
        ?int $rateLimitRemaining = null
    ) {
        parent::__construct($message, $code, $previous, $errorData);

        $this->retryAfter = $retryAfter;
        $this->rateLimitReset = $rateLimitReset;
        $this->rateLimitRemaining = $rateLimitRemaining;
    }

    /**
     * Get the number of seconds to wait before retrying.
     */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }

    /**
     * Get the timestamp when the rate limit resets.
     */
    public function getRateLimitReset(): ?int
    {
        return $this->rateLimitReset;
    }

    /**
     * Get the number of remaining requests in the current window.
     */
    public function getRateLimitRemaining(): ?int
    {
        return $this->rateLimitRemaining;
    }

    /**
     * Check if this is an application-level rate limit.
     */
    public function isApplicationRateLimit(): bool
    {
        return $this->getCode() === 4 ||
               str_contains(strtolower($this->getMessage()), 'application request limit');
    }

    /**
     * Check if this is a user-level rate limit.
     */
    public function isUserRateLimit(): bool
    {
        return $this->getCode() === 17 ||
               str_contains(strtolower($this->getMessage()), 'user request limit');
    }

    /**
     * Check if this is a temporary rate limit.
     */
    public function isTemporary(): bool
    {
        return $this->retryAfter !== null && $this->retryAfter > 0;
    }

    /**
     * Get suggested wait time in seconds.
     */
    public function getSuggestedWaitTime(): int
    {
        if ($this->retryAfter !== null) {
            return $this->retryAfter;
        }

        if ($this->rateLimitReset !== null) {
            $waitTime = $this->rateLimitReset - time();

            return max(0, $waitTime);
        }

        // Default exponential backoff starting point
        return 60;
    }

    /**
     * Create rate limit exception from headers.
     */
    public static function fromHeaders(
        string $message,
        array $headers,
        int $code = 429
    ): self {
        $retryAfter = isset($headers['Retry-After'])
            ? (int) $headers['Retry-After']
            : null;

        $rateLimitReset = isset($headers['X-RateLimit-Reset'])
            ? (int) $headers['X-RateLimit-Reset']
            : null;

        $rateLimitRemaining = isset($headers['X-RateLimit-Remaining'])
            ? (int) $headers['X-RateLimit-Remaining']
            : null;

        return new self(
            message: $message,
            code: $code,
            retryAfter: $retryAfter,
            rateLimitReset: $rateLimitReset,
            rateLimitRemaining: $rateLimitRemaining
        );
    }

    /**
     * Convert to array for logging/debugging.
     */
    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'retry_after'          => $this->retryAfter,
            'rate_limit_reset'     => $this->rateLimitReset,
            'rate_limit_remaining' => $this->rateLimitRemaining,
            'suggested_wait_time'  => $this->getSuggestedWaitTime(),
            'is_temporary'         => $this->isTemporary(),
        ]);
    }
}

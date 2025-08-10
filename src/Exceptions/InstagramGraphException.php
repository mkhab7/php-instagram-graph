<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Exceptions;

use Exception;
use Throwable;

/**
 * Base exception for Instagram Graph API SDK.
 */
class InstagramGraphException extends Exception
{
    protected array $errorData = [];

    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        array $errorData = []
    ) {
        parent::__construct($message, $code, $previous);
        $this->errorData = $errorData;
    }

    /**
     * Get additional error data from Instagram API.
     */
    public function getErrorData(): array
    {
        return $this->errorData;
    }

    /**
     * Get error type from Instagram API.
     */
    public function getErrorType(): ?string
    {
        return $this->errorData['type'] ?? null;
    }

    /**
     * Get error subcode from Instagram API.
     */
    public function getErrorSubcode(): ?int
    {
        return $this->errorData['error_subcode'] ?? null;
    }

    /**
     * Get Facebook trace ID for debugging.
     */
    public function getFacebookTraceId(): ?string
    {
        return $this->errorData['fbtrace_id'] ?? null;
    }

    /**
     * Check if this is a specific error type.
     */
    public function isErrorType(string $type): bool
    {
        return $this->getErrorType() === $type;
    }

    /**
     * Create exception from Instagram API error response.
     */
    public static function fromApiError(array $error, int $httpStatusCode = 0): self
    {
        $message = $error['message'] ?? 'Unknown Instagram API error';
        $code = $error['code'] ?? $httpStatusCode;

        return new static($message, $code, errorData: $error);
    }

    /**
     * Convert to array for logging/debugging.
     */
    public function toArray(): array
    {
        return [
            'message'           => $this->getMessage(),
            'code'              => $this->getCode(),
            'file'              => $this->getFile(),
            'line'              => $this->getLine(),
            'error_type'        => $this->getErrorType(),
            'error_subcode'     => $this->getErrorSubcode(),
            'facebook_trace_id' => $this->getFacebookTraceId(),
            'error_data'        => $this->errorData,
        ];
    }
}

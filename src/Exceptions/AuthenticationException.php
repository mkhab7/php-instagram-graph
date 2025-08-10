<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Exceptions;

/**
 * Exception for authentication-related errors.
 */
class AuthenticationException extends InstagramGraphException
{
    /**
     * Check if this is an expired token error.
     */
    public function isExpiredToken(): bool
    {
        return $this->isErrorType('OAuthException') ||
               $this->getCode() === 190 ||
               str_contains(strtolower($this->getMessage()), 'expired');
    }

    /**
     * Check if this is an invalid token error.
     */
    public function isInvalidToken(): bool
    {
        return $this->isErrorType('OAuthException') ||
               $this->getCode() === 190 ||
               str_contains(strtolower($this->getMessage()), 'invalid');
    }

    /**
     * Check if this is a permission error.
     */
    public function isPermissionError(): bool
    {
        return $this->getCode() === 200 ||
               str_contains(strtolower($this->getMessage()), 'permission');
    }

    /**
     * Check if this is a scope error.
     */
    public function isScopeError(): bool
    {
        return str_contains(strtolower($this->getMessage()), 'scope') ||
               str_contains(strtolower($this->getMessage()), 'insufficient');
    }
}

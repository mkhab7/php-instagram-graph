<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Exceptions;

/**
 * Exception for validation errors (HTTP 400).
 */
class ValidationException extends InstagramGraphException
{
    private array $validationErrors = [];

    public function __construct(
        string $message = '',
        int $code = 400,
        ?\Throwable $previous = null,
        array $errorData = [],
        array $validationErrors = []
    ) {
        parent::__construct($message, $code, $previous, $errorData);
        $this->validationErrors = $validationErrors;
    }

    /**
     * Get validation errors.
     */
    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }

    /**
     * Check if there are validation errors for a specific field.
     */
    public function hasFieldError(string $field): bool
    {
        return isset($this->validationErrors[$field]);
    }

    /**
     * Get validation errors for a specific field.
     */
    public function getFieldErrors(string $field): array
    {
        return $this->validationErrors[$field] ?? [];
    }

    /**
     * Check if this is a missing parameter error.
     */
    public function isMissingParameter(): bool
    {
        return str_contains(strtolower($this->getMessage()), 'missing') ||
               str_contains(strtolower($this->getMessage()), 'required');
    }

    /**
     * Check if this is an invalid parameter error.
     */
    public function isInvalidParameter(): bool
    {
        return str_contains(strtolower($this->getMessage()), 'invalid') ||
               str_contains(strtolower($this->getMessage()), 'malformed');
    }

    /**
     * Check if this is a parameter value error.
     */
    public function isParameterValueError(): bool
    {
        return str_contains(strtolower($this->getMessage()), 'value') ||
               str_contains(strtolower($this->getMessage()), 'format');
    }

    /**
     * Create validation exception from API error.
     */
    public static function fromApiError(array $error, int $httpStatusCode = 400): self
    {
        $message = $error['message'] ?? 'Validation error';
        $code = $error['code'] ?? $httpStatusCode;

        $validationErrors = [];

        // Extract field-specific errors if available
        if (isset($error['error_user_msg'])) {
            $validationErrors['user_message'] = [$error['error_user_msg']];
        }

        if (isset($error['error_data']) && is_array($error['error_data'])) {
            foreach ($error['error_data'] as $field => $fieldErrors) {
                $validationErrors[$field] = is_array($fieldErrors) ? $fieldErrors : [$fieldErrors];
            }
        }

        return new self(
            message: $message,
            code: $code,
            errorData: $error,
            validationErrors: $validationErrors
        );
    }

    /**
     * Convert to array for logging/debugging.
     */
    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'validation_errors'        => $this->validationErrors,
            'is_missing_parameter'     => $this->isMissingParameter(),
            'is_invalid_parameter'     => $this->isInvalidParameter(),
            'is_parameter_value_error' => $this->isParameterValueError(),
        ]);
    }
}

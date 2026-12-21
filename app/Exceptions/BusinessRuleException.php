<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A request that is valid in shape but breaks a business rule
 * (out of stock, expired coupon, invalid status change...).
 *
 * Rendered as HTTP 422 for the API and as a flash error for web pages
 * (see bootstrap/app.php), so services never deal with HTTP concerns.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors  optional field-level errors
     */
    public function __construct(string $message, private readonly array $errors = [])
    {
        parent::__construct($message);
    }

    /** @return array<string, list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }
}

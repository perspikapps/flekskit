<?php

namespace Modules\Kontext\Exceptions;

use RuntimeException;

/**
 * Per-minute rate limit or monthly quota exhausted. Rendered as HTTP 429.
 */
class RateLimitExceededException extends RuntimeException
{
    public function __construct(string $message, public readonly int $retryAfter)
    {
        parent::__construct($message);
    }
}

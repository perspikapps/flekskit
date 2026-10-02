<?php

namespace Perspikapps\KlickNative\Client\Exceptions;

use RuntimeException;

/**
 * The server answered with an error (JSON envelope decoded when present).
 */
class ApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(
        public readonly int $status,
        public readonly ?string $errorCode = null,
        string $message = '',
        public readonly array $body = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message !== '' ? $message : "Server answered {$status}.");
    }

    /**
     * Whether retrying the same request later may succeed.
     */
    public function isRetryable(): bool
    {
        return in_array($this->status, [408, 409, 425, 429], true) || $this->status >= 500;
    }
}

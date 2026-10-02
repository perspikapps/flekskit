<?php

namespace Modules\Kontext\Exceptions;

use RuntimeException;

/**
 * An OAuth 2.1 error response (RFC 6749 §5.2 / RFC 7591 §3.2.2).
 */
class OAuthException extends RuntimeException
{
    public function __construct(
        public readonly string $error,
        string $description,
        public readonly int $status = 400,
    ) {
        parent::__construct($description);
    }

    /**
     * @return array<string, string>
     */
    public function toResponse(): array
    {
        return ['error' => $this->error, 'error_description' => $this->getMessage()];
    }
}

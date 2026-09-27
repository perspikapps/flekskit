<?php

namespace Modules\Kontext\Exceptions;

use RuntimeException;

/**
 * The request carried no usable credential for the server. Rendered as
 * HTTP 401 with a `WWW-Authenticate` challenge (RFC 9728 resource metadata).
 */
class McpAuthenticationException extends RuntimeException
{
    public function __construct(string $message, public readonly string $challenge)
    {
        parent::__construct($message);
    }
}

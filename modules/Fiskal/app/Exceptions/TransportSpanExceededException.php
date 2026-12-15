<?php

namespace Modules\Fiskal\Exceptions;

use RuntimeException;

/**
 * Raised when marking a day as transport would make three consecutive
 * transport days. The message is the toast text.
 */
class TransportSpanExceededException extends RuntimeException
{
    public static function make(): self
    {
        return new self('A transport can span 2 days maximum');
    }
}

<?php

/**
 * InvalidPaddleSignature exception
 *
 * @description Thrown when an inbound Paddle webhook fails HMAC verification or
 *              falls outside the replay tolerance window.
 */

namespace Modules\GitKlue\Exceptions;

use RuntimeException;

class InvalidPaddleSignature extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("GitKlue: rejected Paddle webhook - {$reason}.");
    }
}

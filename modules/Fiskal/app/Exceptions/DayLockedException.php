<?php

namespace Modules\Fiskal\Exceptions;

use RuntimeException;

/**
 * Raised when a tap lands on a locked day. The message is the toast text.
 */
class DayLockedException extends RuntimeException
{
    public static function make(): self
    {
        return new self('Day locked, long-press to unlock');
    }
}

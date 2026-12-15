<?php

namespace Modules\Fiskal\Exceptions;

use RuntimeException;

/**
 * Raised when a write touches a day inside a closed fiscal period.
 *
 * The message is the one the UI shows in its toast, so it stays short.
 */
class FiscalPeriodClosedException extends RuntimeException
{
    public static function forDate(string $date): self
    {
        return new self("Fiscal period closed ({$date})");
    }
}

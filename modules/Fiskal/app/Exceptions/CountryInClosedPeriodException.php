<?php

namespace Modules\Fiskal\Exceptions;

use RuntimeException;

/**
 * Raised when a country cannot be changed or removed because some of its days
 * are settled inside a closed period.
 */
class CountryInClosedPeriodException extends RuntimeException
{
    public static function cannotDelete(string $name): self
    {
        return new self("{$name} has days inside a closed fiscal period and cannot be deleted.");
    }

    public static function cannotMoveFiscalStart(string $name): self
    {
        return new self("{$name} has closed fiscal periods, so its fiscal year start can no longer be changed.");
    }
}

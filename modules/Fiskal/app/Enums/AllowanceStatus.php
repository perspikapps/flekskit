<?php

namespace Modules\Fiskal\Enums;

/**
 * Traffic light for a country's remaining days in a fiscal year.
 */
enum AllowanceStatus: string
{
    /**
     * Amber once the remaining days fall to a tenth of the allowance or less.
     */
    public const AMBER_THRESHOLD = 0.10;

    case Green = 'green';
    case Amber = 'amber';
    case Red = 'red';

    /**
     * Green above 10% of the maximum, amber down to zero, red once negative.
     */
    public static function fromRemaining(int $remaining, int $maximum): self
    {
        if ($remaining < 0) {
            return self::Red;
        }

        return $remaining > $maximum * self::AMBER_THRESHOLD
            ? self::Green
            : self::Amber;
    }

    public function color(): string
    {
        return match ($this) {
            self::Green => 'success',
            self::Amber => 'warning',
            self::Red => 'danger',
        };
    }
}

<?php

namespace Modules\Fiskal\Enums;

/**
 * Whether the estimated plan fits the user's habits and their allowances.
 */
enum Feasibility: string
{
    case Fits = 'fits';
    case FitsWithAdjustments = 'fits_with_adjustments';
    case Infeasible = 'infeasible';

    public function color(): string
    {
        return match ($this) {
            self::Fits => 'success',
            self::FitsWithAdjustments => 'warning',
            self::Infeasible => 'danger',
        };
    }

    public function heading(): string
    {
        return match ($this) {
            self::Fits => 'Fits your habits',
            self::FitsWithAdjustments => 'Fits with adjustments',
            self::Infeasible => 'Does not fit',
        };
    }
}

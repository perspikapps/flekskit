<?php

namespace Modules\Fiskal\Support\Estimation;

use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Support\FiscalYear;

/**
 * A country as the estimation engine sees it: an identity, a cap and a fiscal
 * calendar. Deliberately detached from Eloquent so the engine stays pure and
 * trivially testable.
 */
final readonly class EstimationCountry
{
    public function __construct(
        public int $id,
        public string $name,
        public string $color,
        public int $sortOrder,
        public ?int $maxDaysPerFiscalYear,
        public int $fiscalYearStartMonth = 1,
        public int $fiscalYearStartDay = 1,
    ) {}

    public static function fromModel(Country $country): self
    {
        return new self(
            id: $country->id,
            name: $country->name,
            color: $country->color,
            sortOrder: $country->sort_order,
            maxDaysPerFiscalYear: $country->max_days_per_fiscal_year,
            fiscalYearStartMonth: $country->fiscal_year_start_month,
            fiscalYearStartDay: $country->fiscal_year_start_day,
        );
    }

    public function hasMaximum(): bool
    {
        return $this->maxDaysPerFiscalYear !== null;
    }

    public function fiscalYearContaining(string $date): FiscalYear
    {
        return FiscalYear::containing($date, $this->fiscalYearStartMonth, $this->fiscalYearStartDay);
    }
}

<?php

namespace Modules\Fiskal\Support;

use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\FiscalClosure;

/**
 * One row of the fiscal periods screen: a country's fiscal year, what it holds,
 * and whether it has been settled.
 */
final readonly class FiscalPeriod
{
    public function __construct(
        public Country $country,
        public FiscalYear $fiscalYear,
        public Breakdown $breakdown,
        public ?FiscalClosure $closure,
        public bool $isCurrent,
    ) {}

    public function isClosed(): bool
    {
        return $this->closure !== null;
    }

    public function label(): string
    {
        return $this->fiscalYear->label();
    }

    public function status(): string
    {
        return $this->isClosed() ? 'Closed' : 'Open';
    }

    /**
     * Days in this period that are still undefined — worth warning about
     * before the period is settled, because closing freezes them as Grey.
     */
    public function undefinedDays(): int
    {
        return $this->breakdown->undefinedDays;
    }

    public function includesFuture(string $today): bool
    {
        return $this->fiscalYear->end > $today;
    }
}

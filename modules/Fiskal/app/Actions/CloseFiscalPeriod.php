<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\FiscalClosure;
use Modules\Fiskal\Support\FiscalYear;

/**
 * Settle a fiscal period.
 *
 * Closing is declared by one country but binds them all: every day inside the
 * window becomes read-only, because the numbers have been filed and moving a
 * day now would quietly change a return that has already been submitted.
 */
class CloseFiscalPeriod
{
    public function handle(Country $country, FiscalYear $year): FiscalClosure
    {
        return FiscalClosure::query()->firstOrCreate(
            [
                'user_id' => $country->user_id,
                'country_id' => $country->id,
                'period_start' => $year->start,
            ],
            [
                'period_end' => $year->end,
                'closed_at' => now(),
            ],
        );
    }
}

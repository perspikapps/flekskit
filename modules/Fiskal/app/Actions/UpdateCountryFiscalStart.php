<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Exceptions\CountryInClosedPeriodException;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\FiscalClosure;

/**
 * Move a country's fiscal year start.
 *
 * Refused once the country has settled periods: the closures were computed
 * against the old boundaries, so moving the start would redraw the windows
 * under periods that are already filed.
 */
class UpdateCountryFiscalStart
{
    public function handle(Country $country, int $day, int $month): Country
    {
        $hasClosures = FiscalClosure::query()
            ->forUser((int) $country->user_id)
            ->where('country_id', $country->id)
            ->exists();

        if ($hasClosures) {
            throw CountryInClosedPeriodException::cannotMoveFiscalStart($country->name);
        }

        $country->fiscal_year_start_day = $day;
        $country->fiscal_year_start_month = $month;
        $country->save();

        return $country;
    }
}

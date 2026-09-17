<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Models\Setting;
use Modules\Fiskal\Support\Estimation\EstimationCountry;
use Modules\Fiskal\Support\Estimation\EstimationInput;

/**
 * Read one user's world out of the database and hand it to the engine.
 *
 * Kept separate so the engine itself never touches Eloquent: this is the only
 * place where estimation meets persistence.
 */
class BuildEstimationInput
{
    public function handle(int $userId, ?string $today = null): EstimationInput
    {
        $settings = Setting::forUser($userId);

        $countries = Country::query()
            ->forUser($userId)
            ->get()
            ->map(fn (Country $country): EstimationCountry => EstimationCountry::fromModel($country))
            ->all();

        $assignments = DayEntry::query()
            ->forUser($userId)
            ->assigned()
            ->pluck('country_id', 'date')
            ->mapWithKeys(fn (int $countryId, string $date): array => [substr($date, 0, 10) => $countryId])
            ->all();

        return new EstimationInput(
            today: $today ?? today()->toDateString(),
            countries: $countries,
            assignments: $assignments,
            lookbackYears: $settings->estimation_lookback_years,
            decay: $settings->estimation_decay,
            k: $settings->estimation_k,
        );
    }
}

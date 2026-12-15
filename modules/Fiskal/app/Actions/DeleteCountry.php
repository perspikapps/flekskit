<?php

namespace Modules\Fiskal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Fiskal\Exceptions\CountryInClosedPeriodException;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Models\FiscalClosure;

/**
 * Remove a country, deciding what happens to the days it holds.
 *
 * Its days either move to another country or fall back to Grey — they are
 * never silently dropped, because a day that was recorded is evidence. A
 * country holding days inside a settled period cannot be removed at all.
 */
class DeleteCountry
{
    public function handle(Country $country, ?int $reassignToCountryId = null): void
    {
        $this->assertNoClosedDays($country);

        DB::transaction(function () use ($country, $reassignToCountryId): void {
            DayEntry::query()
                ->forUser((int) $country->user_id)
                ->where('country_id', $country->id)
                ->each(function (DayEntry $entry) use ($reassignToCountryId): void {
                    $entry->country_id = $reassignToCountryId;

                    // A Grey day cannot stay locked: on Grey the long press
                    // means transport, so nothing would unlock it.
                    if ($reassignToCountryId === null) {
                        $entry->is_locked = false;
                    }

                    $entry->save();
                });

            FiscalClosure::query()->where('country_id', $country->id)->delete();

            $country->delete();
        });
    }

    /**
     * A day of this country inside any closed period — the country's own, or
     * another country's — makes the deletion a rewrite of settled accounts.
     */
    private function assertNoClosedDays(Country $country): void
    {
        $closures = FiscalClosure::query()->forUser((int) $country->user_id)->get();

        foreach ($closures as $closure) {
            $hasDays = DayEntry::query()
                ->forUser((int) $country->user_id)
                ->where('country_id', $country->id)
                ->betweenDates($closure->period_start, $closure->period_end)
                ->exists();

            if ($hasDays) {
                throw CountryInClosedPeriodException::cannotDelete($country->name);
            }
        }
    }
}

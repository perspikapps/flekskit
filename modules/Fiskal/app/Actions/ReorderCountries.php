<?php

namespace Modules\Fiskal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Fiskal\Models\Country;

/**
 * Reorder the countries, which reorders the calendar's tap cycle.
 *
 * The order is the interaction: tapping a day walks this list, so dragging a
 * country to the top makes it one tap away.
 */
class ReorderCountries
{
    /**
     * @param  array<int, int>  $orderedIds
     */
    public function handle(int $userId, array $orderedIds): void
    {
        DB::transaction(function () use ($userId, $orderedIds): void {
            foreach (array_values($orderedIds) as $position => $countryId) {
                Country::query()
                    ->where('user_id', $userId)
                    ->whereKey($countryId)
                    ->update(['sort_order' => $position]);
            }
        });
    }
}

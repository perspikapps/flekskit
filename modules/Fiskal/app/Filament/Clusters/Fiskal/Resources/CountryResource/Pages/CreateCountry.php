<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource;
use Modules\Fiskal\Models\Country;

class CreateCountry extends CreateRecord
{
    protected static string $resource = CountryResource::class;

    /**
     * A new country joins the end of the tap cycle, so adding one never
     * reshuffles the gestures the user already has in their fingers.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();
        $data['sort_order'] = (int) Country::query()->where('user_id', Auth::id())->max('sort_order') + 1;

        return $data;
    }
}

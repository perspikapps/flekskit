<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Fiskal\Exceptions\CountryInClosedPeriodException;
use Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource;
use Modules\Fiskal\Models\Country;

class EditCountry extends EditRecord
{
    protected static string $resource = CountryResource::class;

    /**
     * The fiscal start is disabled in the form once periods are closed; this is
     * the backstop for anything that gets past the disabled field.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Country $country */
        $country = $this->getRecord();

        $moved = (int) $data['fiscal_year_start_day'] !== $country->fiscal_year_start_day
            || (int) $data['fiscal_year_start_month'] !== $country->fiscal_year_start_month;

        if ($moved && $country->closures()->exists()) {
            throw CountryInClosedPeriodException::cannotMoveFiscalStart($country->name);
        }

        return $data;
    }
}

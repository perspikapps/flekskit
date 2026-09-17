<?php

/**
 * ListEntitlements Page
 *
 * @description Lists the lifetime tiers GitKlue users hold.
 */

namespace Modules\GitKlue\Filament\Resources\EntitlementResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\GitKlue\Filament\Resources\EntitlementResource;

class ListEntitlements extends ListRecords
{
    protected static string $resource = EntitlementResource::class;
}

<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\SyncRunResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\SyncRunResource;

class ViewSyncRun extends ViewRecord
{
    protected static string $resource = SyncRunResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SyncRunResource::retryAction(),
        ];
    }
}

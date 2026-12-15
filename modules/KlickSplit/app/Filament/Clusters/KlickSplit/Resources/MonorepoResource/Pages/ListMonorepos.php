<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource;

class ListMonorepos extends ListRecords
{
    protected static string $resource = MonorepoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

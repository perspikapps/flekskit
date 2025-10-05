<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource;

class ListAds extends ListRecords
{
    protected static string $resource = AdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

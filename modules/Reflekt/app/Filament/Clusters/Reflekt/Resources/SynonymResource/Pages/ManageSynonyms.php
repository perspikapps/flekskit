<?php

namespace Modules\Reflekt\Filament\Clusters\Reflekt\Resources\SynonymResource\Pages;

use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\SynonymResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSynonyms extends ManageRecords
{
    protected static string $resource = SynonymResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

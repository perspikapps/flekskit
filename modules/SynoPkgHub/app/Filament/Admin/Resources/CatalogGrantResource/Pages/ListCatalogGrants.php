<?php

namespace Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource;

class ListCatalogGrants extends ListRecords
{
    protected static string $resource = CatalogGrantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

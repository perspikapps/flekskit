<?php

namespace Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource;

class EditCatalogGrant extends EditRecord
{
    protected static string $resource = CatalogGrantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

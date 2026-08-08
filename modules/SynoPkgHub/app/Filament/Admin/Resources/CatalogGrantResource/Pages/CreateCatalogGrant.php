<?php

namespace Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource;

class CreateCatalogGrant extends CreateRecord
{
    protected static string $resource = CatalogGrantResource::class;

    protected function getRedirectUrl(): string
    {
        return CatalogGrantResource::getUrl('index');
    }
}

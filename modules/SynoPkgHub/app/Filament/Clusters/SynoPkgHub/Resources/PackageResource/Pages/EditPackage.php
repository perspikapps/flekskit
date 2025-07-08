<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

class EditPackage extends EditRecord
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

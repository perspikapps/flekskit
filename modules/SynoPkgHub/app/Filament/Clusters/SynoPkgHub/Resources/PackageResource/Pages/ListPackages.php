<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

class ListPackages extends ListRecords
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

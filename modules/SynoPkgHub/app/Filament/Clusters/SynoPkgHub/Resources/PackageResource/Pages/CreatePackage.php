<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

class CreatePackage extends CreateRecord
{
    protected static string $resource = PackageResource::class;
}

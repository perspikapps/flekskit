<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

/**
 * View page for an individual Package record.
 *
 * @package Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages
 */
class ViewPackage extends ViewRecord
{
    protected static string $resource = PackageResource::class;

    /**
     * @return array<\Filament\Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}

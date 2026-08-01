<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\PackagesStepWidget;

/**
 * List page for the Package resource.
 *
 * @package Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages
 */
class ListPackages extends ListRecords
{
    protected static string $resource = PackageResource::class;

    /**
     * No header actions — packages are imported automatically via webhooks or the Import command.
     *
     * @return array<\Filament\Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            PackagesStepWidget::class,
        ];
    }
}


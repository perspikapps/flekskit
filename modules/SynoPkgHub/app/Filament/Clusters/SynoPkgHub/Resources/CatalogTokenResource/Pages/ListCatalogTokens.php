<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\CatalogTokensStepWidget;

/**
 * List page for the CatalogToken resource.
 */
class ListCatalogTokens extends ListRecords
{
    protected static string $resource = CatalogTokenResource::class;

    /**
     * @return array<\Filament\Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CatalogTokenResource::generateAction(),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            CatalogTokensStepWidget::class,
        ];
    }
}

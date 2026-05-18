<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\ImportLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\ImportLogResource;

/**
 * List page for the ImportLog resource.
 *
 * @package Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\ImportLogResource\Pages
 */
class ListImportLogs extends ListRecords
{
    protected static string $resource = ImportLogResource::class;

    /**
     * No header actions — logs are written automatically by the system.
     *
     * @return array<\Filament\Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}

<?php

namespace Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;

class ListRuntimeHosts extends ListRecords
{
    protected static string $resource = RuntimeHostResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

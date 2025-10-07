<?php

namespace Modules\Reflekt\Filament\Clusters\Reflekt\Resources\TaskResource\Pages;

use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\TaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

<?php

namespace Modules\Reflekt\Filament\Clusters\Reflekt\Resources\TaskResource\Pages;

use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\TaskResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateTask extends CreateRecord
{
    protected static string $resource = TaskResource::class;
}

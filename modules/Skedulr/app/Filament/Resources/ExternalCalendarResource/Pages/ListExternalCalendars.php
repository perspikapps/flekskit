<?php

namespace Modules\Skedulr\Filament\Resources\ExternalCalendarResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Skedulr\Filament\Resources\ExternalCalendarResource;

class ListExternalCalendars extends ListRecords
{
    protected static string $resource = ExternalCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

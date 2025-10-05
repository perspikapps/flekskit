<?php

namespace Modules\Skedulr\Filament\Resources\ExternalCalendarResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Skedulr\Filament\Resources\ExternalCalendarResource;

class EditExternalCalendar extends EditRecord
{
    protected static string $resource = ExternalCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

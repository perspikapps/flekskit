<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource;

class EditAd extends EditRecord
{
    protected static string $resource = AdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

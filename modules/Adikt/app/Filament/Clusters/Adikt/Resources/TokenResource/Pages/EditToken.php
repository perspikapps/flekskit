<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources\TokenResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\TokenResource;

class EditToken extends EditRecord
{
    protected static string $resource = TokenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

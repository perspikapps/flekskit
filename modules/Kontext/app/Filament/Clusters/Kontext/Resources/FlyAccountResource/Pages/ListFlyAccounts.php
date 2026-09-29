<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource;

class ListFlyAccounts extends ListRecords
{
    protected static string $resource = FlyAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Connect Fly.io account')];
    }
}

<?php

namespace Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;

class ListFlyAccounts extends ListRecords
{
    protected static string $resource = FlyAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add platform account')];
    }
}

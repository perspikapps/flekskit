<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource;
use Illuminate\Support\Facades\Auth;

class CreateAd extends CreateRecord
{
    protected static string $resource = AdResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['team_id'] = Auth::user()->currentTeam->id;

        return $data;
    }
}

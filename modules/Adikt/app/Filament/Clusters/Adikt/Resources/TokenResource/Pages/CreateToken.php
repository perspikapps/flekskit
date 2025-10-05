<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources\TokenResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\TokenResource;
use Illuminate\Support\Facades\Auth;

class CreateToken extends CreateRecord
{
    protected static string $resource = TokenResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['team_id'] = Auth::user()->currentTeam->id;
        $data['user_id'] = Auth::id();

        return $data;
    }
}

<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;

class EditGithubAppVisibility extends EditRecord
{
    protected static string $resource = GithubAppVisibilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

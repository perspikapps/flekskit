<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource;

class ViewGithubInstallation extends ViewRecord
{
    protected static string $resource = GithubInstallationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

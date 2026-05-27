<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource;

class ViewGithubAppInstallation extends ViewRecord
{
    protected static string $resource = GithubAppInstallationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

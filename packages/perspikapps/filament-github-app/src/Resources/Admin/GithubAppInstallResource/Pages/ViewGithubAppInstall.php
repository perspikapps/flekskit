<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource;

class ViewGithubAppInstall extends ViewRecord
{
    protected static string $resource = GithubAppInstallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

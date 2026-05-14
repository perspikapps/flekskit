<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource;

class ListGithubAppInstallations extends ListRecords
{
    protected static string $resource = GithubAppInstallationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action for admin - installations come from users
        ];
    }
}

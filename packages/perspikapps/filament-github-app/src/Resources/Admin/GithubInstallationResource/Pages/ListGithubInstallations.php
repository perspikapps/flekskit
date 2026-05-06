<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource;

class ListGithubInstallations extends ListRecords
{
    protected static string $resource = GithubInstallationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action for admin - installations come from users
        ];
    }
}

<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource;

class ListGithubAppInstalls extends ListRecords
{
    protected static string $resource = GithubAppInstallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action for admin - installations come from users
        ];
    }
}

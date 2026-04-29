<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource;

class ListGithubAppInstalls extends ListRecords
{
    protected static string $resource = GithubAppInstallResource::class;

    protected $listeners = ['refreshPage' => '$refresh'];

    protected function getHeaderActions(): array
    {
        return [];
    }
}

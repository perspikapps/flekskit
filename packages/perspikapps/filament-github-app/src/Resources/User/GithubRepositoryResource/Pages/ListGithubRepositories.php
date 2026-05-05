<?php

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubRepositoryResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\User\GithubRepositoryResource;

class ListGithubRepositories extends ListRecords
{
    protected static string $resource = GithubRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

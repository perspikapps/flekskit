<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubRepositoryResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubRepositoryResource;

class ListGithubRepositories extends ListRecords
{
    protected static string $resource = GithubRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

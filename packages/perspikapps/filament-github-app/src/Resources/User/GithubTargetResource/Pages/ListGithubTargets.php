<?php

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource;

class ListGithubTargets extends ListRecords
{
    protected static string $resource = GithubTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

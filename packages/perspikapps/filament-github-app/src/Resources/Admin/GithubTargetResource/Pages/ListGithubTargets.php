<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;

class ListGithubTargets extends ListRecords
{
    protected static string $resource = GithubTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

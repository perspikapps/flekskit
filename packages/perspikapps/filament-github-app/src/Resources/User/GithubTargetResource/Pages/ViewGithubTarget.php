<?php

namespace Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource;

class ViewGithubTarget extends ViewRecord
{
    protected static string $resource = GithubTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
